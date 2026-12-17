<?php

namespace App\Services;

use App\Models\AbsensiSiswa;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\School;
use App\Models\Siswa;
use Illuminate\Support\Collection;

class LegerService
{
    /**
     * Susun seluruh data Leger Nilai untuk 1 kelas dan periode akademik tertentu.
     */
    public function buildForKelas(Kelas $kelas, School $school, string $tahunAjaran, string $semester): array
    {
        $isGenap = ($semester == '2' || strtolower($semester) === 'genap');
        $semesterLabel = $isGenap ? '2 (Genap)' : '1 (Ganjil)';
        $semesterVariants = $isGenap ? ['2', 'Genap'] : ['1', 'Ganjil'];

        $kkm = (float) ($kelas->kkm ?? 75);

        $waliKelas = $kelas->waliKelas;
        if (!$waliKelas && $kelas->wali_kelas_nama) {
            $waliKelas = Guru::where('nama', $kelas->wali_kelas_nama)->first();
        }

        $siswas = Siswa::where('kelas_id', $kelas->id)
            ->orderBy('nama')
            ->get();

        $siswaIds = $siswas->pluck('id');
        $mapels = $this->getOrderedMapelsForKelas($kelas, $school, $siswaIds);

        $penilaians = $siswaIds->isNotEmpty()
            ? Nilai::where('kelas_id', $kelas->id)
                ->whereIn('siswa_id', $siswaIds)
                ->where('tahun_ajaran', $tahunAjaran)
                ->whereIn('semester', $semesterVariants)
                ->get()
                ->groupBy('siswa_id')
            : collect();

        $absensis = $siswaIds->isNotEmpty()
            ? AbsensiSiswa::whereIn('siswa_id', $siswaIds)
                ->where('tahun_ajaran', $tahunAjaran)
                ->whereIn('semester', $semesterVariants)
                ->get()
                ->keyBy('siswa_id')
            : collect();

        $rows = collect();
        foreach ($siswas as $siswa) {
            $sNilais = ($penilaians->get($siswa->id) ?? collect())->keyBy('mapel_id');
            $sAbsensi = $absensis->get($siswa->id);

            $scores = [];
            $filledValues = [];
            $belowKkmCount = 0;

            foreach ($mapels as $mapel) {
                /** @var Nilai|null $nilaiRec */
                $nilaiRec = $sNilais->get($mapel->id);
                $val = ($nilaiRec && $nilaiRec->nilai_akhir !== null) ? (float) $nilaiRec->nilai_akhir : null;
                $isBelow = $val !== null && $val < $kkm;

                if ($val !== null) {
                    $filledValues[] = $val;
                    if ($isBelow) {
                        $belowKkmCount++;
                    }
                }

                $scores[$mapel->id] = [
                    'nilai_akhir' => $val,
                    'rata_harian' => ($nilaiRec && $nilaiRec->rata_sumatif_harian !== null) ? (float) $nilaiRec->rata_sumatif_harian : null,
                    'sts' => ($nilaiRec && $nilaiRec->nilai_uts !== null) ? (float) $nilaiRec->nilai_uts : null,
                    'sas' => ($nilaiRec && $nilaiRec->nilai_uas !== null) ? (float) $nilaiRec->nilai_uas : null,
                    'is_below_kkm' => $isBelow,
                ];
            }

            $filledCount = count($filledValues);
            $jumlahNilai = $filledCount > 0 ? round(array_sum($filledValues), 1) : null;
            $rataRata = $filledCount > 0 ? round(array_sum($filledValues) / $filledCount, 1) : null;

            $rows->push((object) [
                'siswa' => $siswa,
                'scores' => $scores,
                'mapel_terisi' => $filledCount,
                'jumlah_nilai' => $jumlahNilai,
                'rata_rata' => $rataRata,
                'below_kkm_count' => $belowKkmCount,
                'peringkat' => null,
                'sakit' => (int) ($sAbsensi?->sakit ?? 0),
                'izin' => (int) ($sAbsensi?->izin ?? 0),
                'alpha' => (int) ($sAbsensi?->alpha ?? 0),
                'kenaikan_kelas' => $sAbsensi?->kenaikan_kelas,
            ]);
        }

        // Hitung peringkat kelas berdasarkan rata-rata (tie-breaker: jumlah nilai)
        $ranked = $rows
            ->filter(fn ($r) => $r->rata_rata !== null)
            ->sort(function ($a, $b) {
                if ((float) $b->rata_rata !== (float) $a->rata_rata) {
                    return (float) $b->rata_rata <=> (float) $a->rata_rata;
                }
                return (float) $b->jumlah_nilai <=> (float) $a->jumlah_nilai;
            })
            ->values();

        $prevKey = null;
        $prevRank = 0;
        foreach ($ranked as $pos => $row) {
            $key = $row->rata_rata . '|' . $row->jumlah_nilai;
            $rank = ($key === $prevKey) ? $prevRank : ($pos + 1);
            $row->peringkat = $rank;
            $prevKey = $key;
            $prevRank = $rank;
        }

        // Rekap statistik per mapel di kelas
        $mapelStats = [];
        foreach ($mapels as $mapel) {
            $vals = $rows
                ->map(fn ($r) => $r->scores[$mapel->id]['nilai_akhir'] ?? null)
                ->filter(fn ($v) => $v !== null)
                ->values();

            $mapelStats[$mapel->id] = [
                'filled_count' => $vals->count(),
                'sum' => $vals->isNotEmpty() ? round($vals->sum(), 1) : null,
                'avg' => $vals->isNotEmpty() ? round($vals->avg(), 1) : null,
                'max' => $vals->isNotEmpty() ? round((float) $vals->max(), 1) : null,
                'min' => $vals->isNotEmpty() ? round((float) $vals->min(), 1) : null,
                'tuntas_count' => $vals->filter(fn ($v) => $v >= $kkm)->count(),
            ];
        }

        $studentAvgs = $rows->pluck('rata_rata')->filter(fn ($v) => $v !== null);
        $summary = [
            'total_siswa' => $siswas->count(),
            'total_mapel' => $mapels->count(),
            'class_avg' => $studentAvgs->isNotEmpty() ? round($studentAvgs->avg(), 1) : null,
            'highest_avg' => $studentAvgs->isNotEmpty() ? round((float) $studentAvgs->max(), 1) : null,
            'lowest_avg' => $studentAvgs->isNotEmpty() ? round((float) $studentAvgs->min(), 1) : null,
            'kkm' => $kkm,
        ];

        return [
            'school' => $school,
            'kelas' => $kelas,
            'waliKelas' => $waliKelas,
            'tahunAjaran' => $tahunAjaran,
            'semester' => $semester,
            'isGenap' => $isGenap,
            'semesterLabel' => $semesterLabel,
            'mapels' => $mapels,
            'rows' => $rows,
            'mapelStats' => $mapelStats,
            'summary' => $summary,
        ];
    }

    /**
     * Ambil daftar mapel kelas terurut sesuai standar urutan rapor Kurikulum Merdeka.
     */
    public function getOrderedMapelsForKelas(Kelas $kelas, School $school, Collection $siswaIds): Collection
    {
        $mapelIds = $kelas->guruMapelKelas()->pluck('mapel_id')->unique();
        $mapels = $mapelIds->isNotEmpty() ? Mapel::whereIn('id', $mapelIds)->get() : collect();

        if ($mapels->isEmpty()) {
            $mapelsInPenilaian = $siswaIds->isNotEmpty()
                ? Nilai::whereIn('siswa_id', $siswaIds)->pluck('mapel_id')->unique()
                : collect();

            $mapels = $mapelsInPenilaian->isNotEmpty()
                ? Mapel::whereIn('id', $mapelsInPenilaian)->get()
                : Mapel::where('school_id', $school->id)->get();
        }

        $umum = collect();
        $kejuruan = collect();
        $mulok = collect();

        foreach ($mapels as $m) {
            $nama = strtolower((string) $m->nama_mapel);
            $kelompok = strtolower((string) $m->kelompok);

            if (
                str_contains($kelompok, 'lokal') ||
                str_contains($kelompok, 'mulok') ||
                str_contains($nama, 'lampung') ||
                str_contains($nama, 'daerah') ||
                str_contains($nama, 'muatan lokal')
            ) {
                $m->kelompok_leger = 'Muatan Lokal';
                $mulok->push($m);
            } elseif (
                str_contains($kelompok, 'kejuruan') ||
                str_contains($kelompok, 'produktif') ||
                str_contains($nama, 'otomotif') ||
                str_contains($nama, 'busana') ||
                str_contains($nama, 'mesin') ||
                str_contains($nama, 'chasis') ||
                str_contains($nama, 'kelistrikan') ||
                str_contains($nama, 'menjahit') ||
                str_contains($nama, 'pola') ||
                str_contains($nama, 'tekstil') ||
                str_contains($nama, 'desain') ||
                str_contains($nama, 'kejuruan') ||
                str_contains($nama, 'produk kreatif') ||
                str_contains($nama, 'bengkel') ||
                str_contains($nama, 'injeksi')
            ) {
                $m->kelompok_leger = 'Kejuruan';
                $kejuruan->push($m);
            } else {
                $m->kelompok_leger = 'Umum';
                $umum->push($m);
            }
        }

        $orderMap = [
            'agama' => 1,
            'pancasila' => 2,
            'bahasa indonesia' => 3,
            'matematika' => 4,
            'bahasa inggris' => 5,
            'sejarah' => 6,
            'jasmani' => 7,
            'pjok' => 7,
            'olahraga' => 7,
            'seni' => 8,
            'informatika' => 9,
            'ipas' => 10,
            'ilmu pengetahuan alam dan sosial' => 10,
            'anti korupsi' => 11,
        ];

        $getPriority = function ($m) use ($orderMap) {
            $nama = strtolower($m->nama_mapel);
            foreach ($orderMap as $key => $prio) {
                if (str_contains($nama, $key)) {
                    return $prio;
                }
            }
            return 99;
        };

        return $umum->sortBy($getPriority)
            ->concat($kejuruan->sortBy('nama_mapel'))
            ->concat($mulok->sortBy('nama_mapel'))
            ->values();
    }
}
