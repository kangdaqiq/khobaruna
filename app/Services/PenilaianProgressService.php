<?php

namespace App\Services;

use App\Models\GuruMapelKelas;
use App\Models\Nilai;
use App\Models\TujuanPembelajaran;
use Illuminate\Support\Collection;

class PenilaianProgressService
{
    /**
     * Hitung progres penilaian berbasis slot komponen (Sumatif Harian per TP, STS, SAS, dan Deskripsi Capaian)
     * untuk daftar penugasan mengajar (GuruMapelKelas).
     *
     * @param Collection<int, GuruMapelKelas> $assignments
     */
    public function attachProgressToAssignments(Collection $assignments, string $tahunAjaran, array $semesterVariants): Collection
    {
        if ($assignments->isEmpty()) {
            return $assignments;
        }

        $kelasIds = $assignments->pluck('kelas_id')->filter()->unique()->values();
        $mapelIds = $assignments->pluck('mapel_id')->filter()->unique()->values();
        $tingkats = $assignments->map(fn ($a) => $a->kelas?->tingkat)->filter()->unique()->values();

        // Batch query jumlah TP aktif per (mapel_id, tingkat)
        $tpCounts = TujuanPembelajaran::query()
            ->selectRaw('mapel_id, tingkat, COUNT(*) as total')
            ->whereIn('mapel_id', $mapelIds)
            ->when($tingkats->isNotEmpty(), fn ($q) => $q->whereIn('tingkat', $tingkats))
            ->groupBy('mapel_id', 'tingkat')
            ->get()
            ->keyBy(fn ($row) => $row->mapel_id . '|' . $row->tingkat);

        // Batch query semua Nilai untuk kelas & mapel terkait pada periode aktif
        $nilaisGrouped = Nilai::query()
            ->whereIn('kelas_id', $kelasIds)
            ->whereIn('mapel_id', $mapelIds)
            ->where('tahun_ajaran', $tahunAjaran)
            ->whereIn('semester', $semesterVariants)
            ->get()
            ->groupBy(fn ($n) => $n->kelas_id . '|' . $n->mapel_id);

        return $assignments->map(function (GuruMapelKelas $assign) use ($tpCounts, $nilaisGrouped) {
            $siswas = $assign->kelas?->siswas ?? collect();
            $tingkat = $assign->kelas?->tingkat ?? '';
            $tpCount = (int) ($tpCounts->get($assign->mapel_id . '|' . $tingkat)?->total ?? 0);
            $nilaiBySiswa = ($nilaisGrouped->get($assign->kelas_id . '|' . $assign->mapel_id) ?? collect())->keyBy('siswa_id');

            $stats = $this->calculateClassMapelProgress($siswas, $nilaiBySiswa, $assign, $tpCount);

            $assign->total_siswa = $stats['total_siswa'];
            $assign->filled_count = $stats['complete_students'];
            $assign->complete_students = $stats['complete_students'];
            $assign->total_slots = $stats['total_slots'];
            $assign->filled_slots = $stats['filled_slots'];
            $assign->progress = $stats['progress'];
            $assign->missing_components = $stats['missing_components'];
            $assign->tp_count = $tpCount;

            return $assign;
        });
    }

    /**
     * Hitung progres detail 1 rombel & 1 mapel berbasis slot komponen.
     *
     * @param Collection<int, \App\Models\Siswa> $siswas
     * @param Collection<int, Nilai> $nilaiBySiswa Keyed by siswa_id
     */
    public function calculateClassMapelProgress(
        Collection $siswas,
        Collection $nilaiBySiswa,
        ?GuruMapelKelas $gmk,
        int $tpCount
    ): array {
        $totalSiswa = $siswas->count();
        $bobotHarian = $gmk && isset($gmk->bobot_harian) ? (int) $gmk->bobot_harian : 50;
        $bobotSts = $gmk && isset($gmk->bobot_sts) ? (int) $gmk->bobot_sts : 20;
        $bobotSas = $gmk && isset($gmk->bobot_sas) ? (int) $gmk->bobot_sas : 30;

        $requireHarian = $bobotHarian > 0;
        $requireSts = $bobotSts > 0;
        $requireSas = $bobotSas > 0;

        // Jika bobot harian > 0 namun TP belum dibuat, tetap hitung minimal 1 slot harian agar progres tidak pernah palsu 100%
        $sumatifSlotsPerSiswa = $requireHarian ? ($tpCount > 0 ? min(6, $tpCount) : 1) : 0;
        $stsSlotsPerSiswa = $requireSts ? 1 : 0;
        $sasSlotsPerSiswa = $requireSas ? 1 : 0;
        $deskripsiSlotsPerSiswa = 1; // Deskripsi capaian kompetensi wajib digenerate/diisi

        $slotsPerSiswa = $sumatifSlotsPerSiswa + $stsSlotsPerSiswa + $sasSlotsPerSiswa + $deskripsiSlotsPerSiswa;
        $totalSlots = $totalSiswa * $slotsPerSiswa;

        $filledSlots = 0;
        $completeStudents = 0;
        $filledSumatifSlots = 0;
        $filledStsSlots = 0;
        $filledSasSlots = 0;
        $filledDeskripsiSlots = 0;

        foreach ($siswas as $siswa) {
            /** @var Nilai|null $nilai */
            $nilai = $nilaiBySiswa->get($siswa->id);
            $studentEval = $this->evaluateStudentRecord($nilai, $requireHarian, $tpCount, $requireSts, $requireSas);

            $filledSumatifSlots += $studentEval['sumatif_filled'];
            $filledStsSlots += $studentEval['sts_filled'];
            $filledSasSlots += $studentEval['sas_filled'];
            $filledDeskripsiSlots += $studentEval['deskripsi_filled'];

            $studentTotalFilled = $studentEval['filled_slots'];
            $filledSlots += $studentTotalFilled;

            if ($slotsPerSiswa > 0 && $studentTotalFilled === $slotsPerSiswa) {
                $completeStudents++;
            }
        }

        $missingComponents = [];
        if ($totalSiswa > 0) {
            if ($requireHarian) {
                if ($tpCount === 0) {
                    $missingComponents[] = 'TP belum diisi';
                } elseif ($filledSumatifSlots < ($totalSiswa * $sumatifSlotsPerSiswa)) {
                    $missingComponents[] = "Sumatif ({$filledSumatifSlots}/" . ($totalSiswa * $sumatifSlotsPerSiswa) . ')';
                }
            }
            if ($requireSts && $filledStsSlots < $totalSiswa) {
                $missingComponents[] = "STS ({$filledStsSlots}/{$totalSiswa})";
            }
            if ($requireSas && $filledSasSlots < $totalSiswa) {
                $missingComponents[] = "SAS ({$filledSasSlots}/{$totalSiswa})";
            }
            if ($filledDeskripsiSlots < $totalSiswa) {
                $missingComponents[] = "Deskripsi ({$filledDeskripsiSlots}/{$totalSiswa})";
            }
        }

        $progress = 0;
        if ($totalSlots > 0) {
            if ($filledSlots >= $totalSlots) {
                $progress = 100;
            } elseif ($filledSlots > 0) {
                // Jangan bulatkan ke 100% selama masih ada slot yang belum terisi
                $progress = max(1, (int) floor(($filledSlots / $totalSlots) * 100));
            }
        }

        return [
            'total_siswa' => $totalSiswa,
            'complete_students' => $completeStudents,
            'total_slots' => $totalSlots,
            'filled_slots' => $filledSlots,
            'progress' => $progress,
            'missing_components' => $missingComponents,
        ];
    }

    /**
     * Evaluasi kelengkapan slot komponen untuk 1 siswa pada 1 mapel.
     */
    public function evaluateStudentRecord(
        ?Nilai $nilai,
        bool $requireHarian,
        int $tpCount,
        bool $requireSts,
        bool $requireSas
    ): array {
        $sumatifTarget = $requireHarian ? ($tpCount > 0 ? min(6, $tpCount) : 1) : 0;
        $totalSlots = $sumatifTarget + ($requireSts ? 1 : 0) + ($requireSas ? 1 : 0) + 1;

        $sumatifFilled = 0;
        if ($requireHarian && $tpCount > 0 && $nilai) {
            for ($i = 1; $i <= $sumatifTarget; $i++) {
                if ($nilai->{"sumatif_{$i}"} !== null) {
                    $sumatifFilled++;
                }
            }
        }

        $stsFilled = ($requireSts && $nilai && $nilai->nilai_uts !== null) ? 1 : 0;
        $sasFilled = ($requireSas && $nilai && $nilai->nilai_uas !== null) ? 1 : 0;
        $deskripsiFilled = ($nilai && trim((string) $nilai->capaian_kompetensi) !== '') ? 1 : 0;

        $filledSlots = $sumatifFilled + $stsFilled + $sasFilled + $deskripsiFilled;

        return [
            'total_slots' => $totalSlots,
            'filled_slots' => $filledSlots,
            'is_complete' => $totalSlots > 0 && $filledSlots === $totalSlots,
            'sumatif_filled' => $sumatifFilled,
            'sts_filled' => $stsFilled,
            'sas_filled' => $sasFilled,
            'deskripsi_filled' => $deskripsiFilled,
        ];
    }
}
