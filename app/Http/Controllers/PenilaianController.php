<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\GuruMapelKelas;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\School;
use App\Models\Siswa;
use App\Models\User;
use App\Services\ExamSyncService;
use App\Services\PenilaianProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PenilaianController extends Controller
{
    /**
     * Halaman Utama Penilaian: Daftar Rombel & Mapel yang Diampu oleh Guru yang Sedang Login
     */
    public function index(Request $request, PenilaianProgressService $progressService)
    {
        $user = Auth::user();
        $role = $user?->role ?? User::ROLE_ADMIN;
        $guru = $user?->guru;
        $mode = $request->input('mode'); // 'mengajar' atau null (supervisi)

        // Tentukan mode Guru Mapel:
        // - Role Guru biasa atau Wali Kelas otomatis mode guru mapel
        // - Role Waka Kurikulum jika mengakses ?mode=mengajar
        $isGuruMode = ($role === User::ROLE_GURU) ||
                      ($role === User::ROLE_WALI_KELAS) ||
                      ($role === User::ROLE_WAKA_KURIKULUM && $mode === 'mengajar');

        // Query penugasan mengajar
        $query = GuruMapelKelas::with(['guru', 'mapel', 'kelas.siswas', 'lockedBy']);

        if ($isGuruMode) {
            // Guru & Wali Kelas (atau Waka Kurikulum saat membuka Kelas Saya)
            // HANYA menampilkan kelas dan mapel yang diampunya saja!
            if (!$guru) {
                return view('pages.penilaian.index', [
                    'assignments' => collect(),
                    'isGuru' => true,
                    'isGuruMode' => true,
                    'isWaka' => $role === User::ROLE_WAKA_KURIKULUM,
                    'hasGuruProfile' => false,
                    'mode' => $mode,
                    'guru' => null,
                    'gurus' => collect(),
                    'kelases' => collect(),
                    'mapels' => collect(),
                    'error' => 'Data profil guru Anda belum terhubung dengan akun login.',
                ]);
            }
            $query->where('guru_id', $guru->id);
        } else {
            // Admin atau Waka Kurikulum (Supervisi seluruh rombel)
            if ($request->filled('guru_id')) {
                $query->where('guru_id', $request->guru_id);
            }
            if ($request->filled('kelas_id')) {
                $query->where('kelas_id', $request->kelas_id);
            }
            if ($request->filled('mapel_id')) {
                $query->where('mapel_id', $request->mapel_id);
            }
        }

        $school = School::first();
        $activeTahunAjaran = $school->tahun_ajaran ?? '2025/2026';
        $activeSemester = $school->semester ?? '2';
        $semesterVariants = ($activeSemester == '2' || strtolower($activeSemester) === 'genap') ? ['2', 'Genap'] : ['1', 'Ganjil'];

        $assignments = $progressService->attachProgressToAssignments(
            $query->get(),
            $activeTahunAjaran,
            $semesterVariants
        )->sort(function ($a, $b) {
            if ((int) $b->progress !== (int) $a->progress) {
                return (int) $b->progress <=> (int) $a->progress;
            }

            if ((bool) $b->is_locked !== (bool) $a->is_locked) {
                return (int) $b->is_locked <=> (int) $a->is_locked;
            }

            $mapelCmp = strcmp((string) ($a->mapel?->nama_mapel ?? ''), (string) ($b->mapel?->nama_mapel ?? ''));
            if ($mapelCmp !== 0) {
                return $mapelCmp;
            }

            return strcmp((string) ($a->kelas?->nama_kelas ?? ''), (string) ($b->kelas?->nama_kelas ?? ''));
        })->values();

        $gurus = !$isGuruMode ? Guru::orderBy('nama')->get() : collect();
        $kelases = !$isGuruMode ? Kelas::orderBy('nama_kelas')->get() : collect();
        $mapels = !$isGuruMode ? Mapel::orderBy('nama_mapel')->get() : collect();
        $isAdmin = $role === User::ROLE_ADMIN;
        $sampleBobot = GuruMapelKelas::first();
        $lockedCount = $assignments->where('is_locked', true)->count();
        $readyToLockCount = $assignments->filter(fn ($a) => !$a->is_locked && $a->progress === 100 && $a->total_siswa > 0)->count();

        // Filter status kunci (Terkunci / Terbuka) & status progres (100% / <100% / 0%)
        $lockStatus = $request->input('lock_status');
        if ($lockStatus === 'locked') {
            $assignments = $assignments->filter(fn ($a) => (bool) $a->is_locked)->values();
        } elseif ($lockStatus === 'unlocked') {
            $assignments = $assignments->filter(fn ($a) => !$a->is_locked)->values();
        }

        $progressStatus = $request->input('progress_status');
        if ($progressStatus === 'complete') {
            $assignments = $assignments->filter(fn ($a) => (int) $a->progress === 100)->values();
        } elseif ($progressStatus === 'incomplete') {
            $assignments = $assignments->filter(fn ($a) => (int) $a->progress < 100)->values();
        } elseif ($progressStatus === 'empty') {
            $assignments = $assignments->filter(fn ($a) => (int) $a->progress === 0)->values();
        }

        return view('pages.penilaian.index', [
            'assignments' => $assignments,
            'isGuru' => $isGuruMode,
            'isGuruMode' => $isGuruMode,
            'isWaka' => $role === User::ROLE_WAKA_KURIKULUM,
            'isAdmin' => $isAdmin,
            'lockedCount' => $lockedCount,
            'readyToLockCount' => $readyToLockCount,
            'lockStatus' => $lockStatus,
            'progressStatus' => $progressStatus,
            'bobotHarian' => $sampleBobot?->bobot_harian ?? 50,
            'bobotSts' => $sampleBobot?->bobot_sts ?? 20,
            'bobotSas' => $sampleBobot?->bobot_sas ?? 30,
            'hasGuruProfile' => (bool) $guru,
            'mode' => $mode,
            'guru' => $guru,
            'gurus' => $gurus,
            'kelases' => $kelases,
            'mapels' => $mapels,
            'activeTahunAjaran' => $activeTahunAjaran,
            'activeSemester' => $activeSemester,
        ]);
    }

    /**
     * Lembar Penilaian Siswa per Kelas dan Mapel
     */
    public function input(Kelas $kelas, Mapel $mapel, ExamSyncService $examSyncService)
    {
        $this->authorizeTeacherForClassAndMapel($kelas, $mapel);

        $school = School::first();
        $activeTahunAjaran = $school->tahun_ajaran ?? '2025/2026';
        $activeSemester = $school->semester ?? '2';
        $semesterVariants = ($activeSemester == '2' || strtolower($activeSemester) === 'genap') ? ['2', 'Genap'] : ['1', 'Ganjil'];

        $siswas = $kelas->siswas()->orderBy('nama')->get();
        $nilais = Nilai::where('kelas_id', $kelas->id)
            ->where('mapel_id', $mapel->id)
            ->where('tahun_ajaran', $activeTahunAjaran)
            ->whereIn('semester', $semesterVariants)
            ->get()
            ->keyBy('siswa_id');

        $assignedGuru = GuruMapelKelas::with(['guru', 'lockedBy'])
            ->where('kelas_id', $kelas->id)
            ->where('mapel_id', $mapel->id)
            ->first();

        // Ambil daftar Tujuan Pembelajaran (TP) untuk mapel & tingkat ini
        $tps = \App\Models\TujuanPembelajaran::where('mapel_id', $mapel->id)
            ->where('tingkat', $kelas->tingkat)
            ->orderBy('urutan')
            ->get();

        // Jumlah sumatif harian otomatis tergantung jumlah TP yang dimasukkan guru (1 s/d 6 TP)
        $tpCount = $tps->count();
        $hasTp = $tpCount > 0;
        $jumlahSumatif = $hasTp ? min(6, $tpCount) : 0;

        // Bobot Harian, STS (Tengah Semester), dan SAS (Akhir Semester)
        $bobotHarian = $assignedGuru?->bobot_harian ?? 50;
        $bobotSts = $assignedGuru?->bobot_sts ?? 20;
        $bobotSas = $assignedGuru?->bobot_sas ?? 30;

        // Ambil daftar ujian dari CBT Exam Web untuk modal penarikan nilai
        $cbtExams = $examSyncService->getAvailableExamsForMapel($mapel->id);
        $isAdmin = Auth::user()?->role === User::ROLE_ADMIN;
        $isLocked = (bool) $assignedGuru?->is_locked;
        $isReadOnly = !$hasTp || ($isLocked && !$isAdmin);

        return view('pages.penilaian.input', compact(
            'kelas',
            'mapel',
            'siswas',
            'nilais',
            'assignedGuru',
            'jumlahSumatif',
            'tpCount',
            'hasTp',
            'bobotHarian',
            'bobotSts',
            'bobotSas',
            'tps',
            'activeTahunAjaran',
            'activeSemester',
            'cbtExams',
            'isAdmin',
            'isLocked',
            'isReadOnly'
        ));
    }

    /**
     * Simpan / Perbarui Nilai Siswa (Sumatif 1-6, Nilai STS, Nilai SAS, Rasio Custom, Nilai Akhir)
     */
    public function store(Request $request, Kelas $kelas, Mapel $mapel)
    {
        $this->authorizeTeacherForClassAndMapel($kelas, $mapel);

        $tpCount = \App\Models\TujuanPembelajaran::where('mapel_id', $mapel->id)
            ->where('tingkat', $kelas->tingkat)
            ->count();

        if ($tpCount === 0) {
            return redirect()->route('penilaian.input', [$kelas->id, $mapel->id])
                ->with('error', 'CP/TP untuk mata pelajaran dan tingkat kelas ini belum diisi. Silakan input CP/TP terlebih dahulu sebelum mengisi atau menyimpan nilai.');
        }

        $user = Auth::user();
        $isAdmin = $user?->role === User::ROLE_ADMIN;
        $guruId = $user->guru?->id;

        $assigned = GuruMapelKelas::where('kelas_id', $kelas->id)->where('mapel_id', $mapel->id)->first();
        if ($assigned?->is_locked && !$isAdmin) {
            return redirect()->route('penilaian.input', [$kelas->id, $mapel->id])
                ->with('error', 'Nilai mata pelajaran ini telah dikunci oleh Administrator setelah peninjauan. Perubahan oleh guru dinonaktifkan hingga Admin membuka kunci.');
        }
        if (!$guruId) {
            $guruId = $assigned?->guru_id ?? 1;
        }

        // Jumlah sumatif otomatis mengikuti jumlah TP aktif (1 s/d 6), bobot nilai HANYA boleh disetting Admin
        $jumlahSumatif = min(6, $tpCount);

        if ($isAdmin) {
            $bobotHarian = max(0, min(100, (int) $request->input('bobot_harian', $assigned?->bobot_harian ?? 50)));
            $bobotSts = max(0, min(100, (int) $request->input('bobot_sts', $assigned?->bobot_sts ?? 20)));
            $bobotSas = max(0, min(100, (int) $request->input('bobot_sas', $assigned?->bobot_sas ?? 30)));
        } else {
            $bobotHarian = $assigned?->bobot_harian ?? 50;
            $bobotSts = $assigned?->bobot_sts ?? 20;
            $bobotSas = $assigned?->bobot_sas ?? 30;
        }

        if ($assigned) {
            $updateData = ['jumlah_sumatif' => $jumlahSumatif];
            if ($isAdmin) {
                $updateData['bobot_harian'] = $bobotHarian;
                $updateData['bobot_sts'] = $bobotSts;
                $updateData['bobot_sas'] = $bobotSas;
            }
            $assigned->update($updateData);
        }

        $school = School::first();
        $activeTahunAjaran = $school->tahun_ajaran ?? '2025/2026';
        $activeSemester = $school->semester ?? '2';

        $grades = $request->input('nilai', []);
        $savedCount = 0;

        foreach ($grades as $siswaId => $row) {
            // Ambil nilai sumatif 1 s/d 6
            $sumatifs = [];
            $validSumatifs = [];

            for ($i = 1; $i <= 6; $i++) {
                $val = (isset($row["sumatif_{$i}"]) && $row["sumatif_{$i}"] !== '') ? (float) $row["sumatif_{$i}"] : null;
                $sumatifs["sumatif_{$i}"] = $val;

                if ($i <= $jumlahSumatif && $val !== null) {
                    $validSumatifs[] = $val;
                }
            }

            // Hitung Rata-rata Sumatif Harian (RSLM)
            $rataHarian = null;
            if (count($validSumatifs) > 0) {
                $rataHarian = round(array_sum($validSumatifs) / count($validSumatifs), 1);
            }

            // Nilai STS (Sumatif Tengah Semester / UTS)
            $sts = null;
            if (isset($row['sts']) && $row['sts'] !== '') {
                $sts = (float) $row['sts'];
            } elseif (isset($row['uts']) && $row['uts'] !== '') {
                $sts = (float) $row['uts'];
            }

            // Nilai SAS (UAS)
            $sas = (isset($row['uas']) && $row['uas'] !== '') ? (float) $row['uas'] : null;

            // Hitung Nilai Akhir Komprehensif (Rata-rata Harian + STS + SAS)
            $nilaiAkhir = $this->calculateNilaiAkhir($rataHarian, $sts, $sas, $bobotHarian, $bobotSts, $bobotSas);

            Nilai::updateOrCreate(
                [
                    'siswa_id' => $siswaId,
                    'kelas_id' => $kelas->id,
                    'mapel_id' => $mapel->id,
                    'tahun_ajaran' => $activeTahunAjaran,
                    'semester' => $activeSemester,
                ],
                [
                    'school_id' => $kelas->school_id,
                    'guru_id' => $guruId,
                    'sumatif_1' => $sumatifs['sumatif_1'],
                    'sumatif_2' => $sumatifs['sumatif_2'],
                    'sumatif_3' => $sumatifs['sumatif_3'],
                    'sumatif_4' => $sumatifs['sumatif_4'],
                    'sumatif_5' => $sumatifs['sumatif_5'],
                    'sumatif_6' => $sumatifs['sumatif_6'],
                    'rata_sumatif_harian' => $rataHarian,
                    'nilai_tugas' => $rataHarian, // kompatibilitas kolom legacy tugas
                    'nilai_uts' => $sts,          // STS (Sumatif Tengah Semester)
                    'nilai_uas' => $sas,          // SAS (Sumatif Akhir Semester)
                    'nilai_akhir' => $nilaiAkhir,
                    'capaian_kompetensi' => !empty($row['capaian']) ? trim($row['capaian']) : null,
                ]
            );
            $savedCount++;
        }

        if ($isAdmin) {
            $this->recalculateAllNilaiForWeights($bobotHarian, $bobotSts, $bobotSas, $kelas->id, $mapel->id);
        }

        return redirect()->route('penilaian.input', [$kelas->id, $mapel->id])
            ->with('success', "Berhasil menyimpan penilaian untuk {$savedCount} siswa di kelas {$kelas->nama_kelas} (Tahun: {$activeTahunAjaran}, Semester: {$activeSemester}) dengan rasio Harian:STS:SAS ({$bobotHarian}:{$bobotSts}:{$bobotSas}).");
    }

    /**
     * Perbarui Bobot Nilai Akhir Global (Khusus Admin) dan Hitung Ulang Semua Nilai yang Sudah Diinput
     */
    public function updateBobot(Request $request)
    {
        if (Auth::user()?->role !== User::ROLE_ADMIN) {
            abort(403, 'Akses Ditolak: Hanya Administrator yang dapat mengatur bobot nilai.');
        }

        $validated = $request->validate([
            'bobot_harian' => 'required|integer|min:0|max:100',
            'bobot_sts' => 'required|integer|min:0|max:100',
            'bobot_sas' => 'required|integer|min:0|max:100',
        ]);

        $bobotHarian = (int) $validated['bobot_harian'];
        $bobotSts = (int) $validated['bobot_sts'];
        $bobotSas = (int) $validated['bobot_sas'];

        if (($bobotHarian + $bobotSts + $bobotSas) <= 0) {
            return back()->with('error', 'Total bobot Harian, STS, dan SAS harus lebih dari 0%.');
        }

        $recalculatedCount = DB::transaction(function () use ($bobotHarian, $bobotSts, $bobotSas) {
            GuruMapelKelas::query()->update([
                'bobot_harian' => $bobotHarian,
                'bobot_sts' => $bobotSts,
                'bobot_sas' => $bobotSas,
            ]);

            return $this->recalculateAllNilaiForWeights($bobotHarian, $bobotSts, $bobotSas);
        });

        return back()->with('success', "Bobot nilai akhir diperbarui menjadi {$bobotHarian}% : {$bobotSts}% : {$bobotSas}%. {$recalculatedCount} data nilai siswa yang sudah diinput berhasil dihitung ulang.");
    }

    /**
     * Hitung Nilai Akhir berbobot dari komponen Rata-rata Harian, STS, dan SAS
     */
    private function calculateNilaiAkhir(?float $rataHarian, ?float $sts, ?float $sas, int $bobotHarian, int $bobotSts, int $bobotSas): ?float
    {
        $weightedSum = 0;
        $totalActiveWeight = 0;

        if ($rataHarian !== null && $bobotHarian > 0) {
            $weightedSum += ($rataHarian * $bobotHarian);
            $totalActiveWeight += $bobotHarian;
        }
        if ($sts !== null && $bobotSts > 0) {
            $weightedSum += ($sts * $bobotSts);
            $totalActiveWeight += $bobotSts;
        }
        if ($sas !== null && $bobotSas > 0) {
            $weightedSum += ($sas * $bobotSas);
            $totalActiveWeight += $bobotSas;
        }

        return $totalActiveWeight > 0 ? round($weightedSum / $totalActiveWeight, 1) : null;
    }

    /**
     * Hitung ulang nilai_akhir untuk semua record Nilai yang sudah diinput
     */
    private function recalculateAllNilaiForWeights(int $bobotHarian, int $bobotSts, int $bobotSas, ?int $kelasId = null, ?int $mapelId = null): int
    {
        $query = Nilai::query();
        if ($kelasId !== null) {
            $query->where('kelas_id', $kelasId);
        }
        if ($mapelId !== null) {
            $query->where('mapel_id', $mapelId);
        }

        $updatedCount = 0;
        $query->chunkById(200, function ($nilais) use ($bobotHarian, $bobotSts, $bobotSas, &$updatedCount) {
            foreach ($nilais as $nilai) {
                $rataHarian = $nilai->rata_sumatif_harian !== null ? (float) $nilai->rata_sumatif_harian : null;
                $sts = $nilai->nilai_uts !== null ? (float) $nilai->nilai_uts : null;
                $sas = $nilai->nilai_uas !== null ? (float) $nilai->nilai_uas : null;

                $newNilaiAkhir = $this->calculateNilaiAkhir($rataHarian, $sts, $sas, $bobotHarian, $bobotSts, $bobotSas);

                if ((float) $nilai->nilai_akhir !== (float) $newNilaiAkhir || ($nilai->nilai_akhir === null) !== ($newNilaiAkhir === null)) {
                    $nilai->nilai_akhir = $newNilaiAkhir;
                    $nilai->save();
                }
                $updatedCount++;
            }
        });

        return $updatedCount;
    }

    /**
     * Tarik Nilai SAS dari Exam Web untuk Rombel dan Mapel Ini (Legacy/Shortcut)
     */
    public function syncSas(Kelas $kelas, Mapel $mapel, ExamSyncService $examSyncService)
    {
        $this->authorizeTeacherForClassAndMapel($kelas, $mapel);

        $isAdmin = Auth::user()?->role === User::ROLE_ADMIN;
        $assigned = GuruMapelKelas::where('kelas_id', $kelas->id)->where('mapel_id', $mapel->id)->first();
        if ($assigned?->is_locked && !$isAdmin) {
            return redirect()->route('penilaian.input', [$kelas->id, $mapel->id])
                ->with('error', 'Nilai mata pelajaran ini telah dikunci oleh Administrator. Penarikan nilai CBT oleh guru dinonaktifkan hingga kunci dibuka.');
        }

        $hasTp = \App\Models\TujuanPembelajaran::where('mapel_id', $mapel->id)
            ->where('tingkat', $kelas->tingkat)
            ->exists();

        if (!$hasTp) {
            return redirect()->route('penilaian.input', [$kelas->id, $mapel->id])
                ->with('error', 'CP/TP untuk mata pelajaran dan tingkat kelas ini belum diisi. Silakan input CP/TP terlebih dahulu sebelum menarik nilai.');
        }

        $school = School::first();
        $activeTahunAjaran = $school->tahun_ajaran ?? '2025/2026';
        $activeSemester = $school->semester ?? '2';

        $result = $examSyncService->syncScoresForClassSubject($kelas->id, $mapel->id, 'sas', null, null, $activeTahunAjaran, $activeSemester);

        if ($result['success']) {
            return redirect()->route('penilaian.input', [$kelas->id, $mapel->id])
                ->with('success', $result['message']);
        }

        return redirect()->route('penilaian.input', [$kelas->id, $mapel->id])
            ->with('error', $result['message']);
    }

    /**
     * Tarik Nilai Fleksibel dari CBT Exam Web (SAS, STS, atau Asesmen Harian ke Sumatif 1-6)
     */
    public function syncCbt(Request $request, Kelas $kelas, Mapel $mapel, ExamSyncService $examSyncService)
    {
        $this->authorizeTeacherForClassAndMapel($kelas, $mapel);

        $isAdmin = Auth::user()?->role === User::ROLE_ADMIN;
        $assigned = GuruMapelKelas::where('kelas_id', $kelas->id)->where('mapel_id', $mapel->id)->first();
        if ($assigned?->is_locked && !$isAdmin) {
            return redirect()->route('penilaian.input', [$kelas->id, $mapel->id])
                ->with('error', 'Nilai mata pelajaran ini telah dikunci oleh Administrator. Penarikan nilai CBT oleh guru dinonaktifkan hingga kunci dibuka.');
        }

        $hasTp = \App\Models\TujuanPembelajaran::where('mapel_id', $mapel->id)
            ->where('tingkat', $kelas->tingkat)
            ->exists();

        if (!$hasTp) {
            return redirect()->route('penilaian.input', [$kelas->id, $mapel->id])
                ->with('error', 'CP/TP untuk mata pelajaran dan tingkat kelas ini belum diisi. Silakan input CP/TP terlebih dahulu sebelum menarik nilai CBT.');
        }

        $request->validate([
            'target_type' => 'required|in:sas,sts,harian',
            'ujian_id' => 'nullable|integer',
            'sumatif_index' => 'nullable|integer|min:1|max:6',
        ]);

        $school = School::first();
        $activeTahunAjaran = $school->tahun_ajaran ?? '2025/2026';
        $activeSemester = $school->semester ?? '2';

        $targetType = $request->input('target_type');
        $ujianId = ($targetType === 'harian' && $request->filled('ujian_id')) ? (int) $request->input('ujian_id') : null;
        $sumatifIndex = ($targetType === 'harian' && $request->filled('sumatif_index')) ? (int) $request->input('sumatif_index') : null;

        $result = $examSyncService->syncScoresForClassSubject(
            $kelas->id,
            $mapel->id,
            $targetType,
            $ujianId,
            $sumatifIndex,
            $activeTahunAjaran,
            $activeSemester
        );

        if ($result['success']) {
            return redirect()->route('penilaian.input', [$kelas->id, $mapel->id])
                ->with('success', $result['message']);
        }

        return redirect()->route('penilaian.input', [$kelas->id, $mapel->id])
            ->with('error', $result['message']);
    }

    /**
     * Kunci atau Buka Kunci Nilai Mapel & Kelas (Khusus Administrator)
     */
    public function toggleLock(Request $request, Kelas $kelas, Mapel $mapel)
    {
        if (Auth::user()?->role !== User::ROLE_ADMIN) {
            abort(403, 'Akses Ditolak: Hanya Administrator yang dapat mengunci atau membuka kunci nilai.');
        }

        $assigned = GuruMapelKelas::where('kelas_id', $kelas->id)
            ->where('mapel_id', $mapel->id)
            ->firstOrFail();

        $nextState = $request->has('locked')
            ? $request->boolean('locked')
            : !$assigned->is_locked;

        $assigned->update([
            'is_locked' => $nextState,
            'locked_at' => $nextState ? now() : null,
            'locked_by' => $nextState ? Auth::id() : null,
        ]);

        $statusMsg = $nextState
            ? "Nilai {$mapel->nama_mapel} kelas {$kelas->nama_kelas} berhasil DIKUNCI. Guru tidak dapat mengedit nilai hingga kunci dibuka."
            : "Kunci nilai {$mapel->nama_mapel} kelas {$kelas->nama_kelas} berhasil DIBUKA. Guru kini dapat mengedit nilai kembali.";

        return back()->with('success', $statusMsg);
    }

    /**
     * Kunci massal semua mapel & kelas yang progresnya sudah 100% (Khusus Administrator)
     */
    public function lockCompleted(PenilaianProgressService $progressService)
    {
        if (Auth::user()?->role !== User::ROLE_ADMIN) {
            abort(403, 'Akses Ditolak: Hanya Administrator yang dapat mengunci nilai.');
        }

        $school = School::first();
        $activeTahunAjaran = $school->tahun_ajaran ?? '2025/2026';
        $activeSemester = $school->semester ?? '2';
        $semesterVariants = ($activeSemester == '2' || strtolower($activeSemester) === 'genap') ? ['2', 'Genap'] : ['1', 'Ganjil'];

        $assignments = $progressService->attachProgressToAssignments(
            GuruMapelKelas::with(['kelas.siswas'])->where('is_locked', false)->get(),
            $activeTahunAjaran,
            $semesterVariants
        );

        $readyIds = $assignments
            ->filter(fn ($a) => $a->progress === 100 && $a->total_siswa > 0)
            ->pluck('id');

        if ($readyIds->isEmpty()) {
            return back()->with('error', 'Tidak ada nilai mapel berstatus 100% yang belum dikunci.');
        }

        $lockedCount = GuruMapelKelas::whereIn('id', $readyIds)->update([
            'is_locked' => true,
            'locked_at' => now(),
            'locked_by' => Auth::id(),
        ]);

        return back()->with('success', "{$lockedCount} nilai mapel yang sudah lengkap 100% berhasil dikunci.");
    }

    /**
     * Buka kunci semua mapel & kelas yang sedang dikunci (Khusus Administrator)
     */
    public function unlockAll()
    {
        if (Auth::user()?->role !== User::ROLE_ADMIN) {
            abort(403, 'Akses Ditolak: Hanya Administrator yang dapat membuka kunci nilai.');
        }

        $unlockedCount = GuruMapelKelas::where('is_locked', true)->update([
            'is_locked' => false,
            'locked_at' => null,
            'locked_by' => null,
        ]);

        if ($unlockedCount === 0) {
            return back()->with('error', 'Saat ini tidak ada nilai mapel yang sedang terkunci.');
        }

        return back()->with('success', "{$unlockedCount} kunci nilai mapel berhasil dibuka kembali.");
    }

    /**
     * API: Dapatkan daftar pelaksanaan ujian di Exam Web untuk mapel ini
     */
    public function getCbtExams(Kelas $kelas, Mapel $mapel, ExamSyncService $examSyncService)
    {
        $this->authorizeTeacherForClassAndMapel($kelas, $mapel);
        $exams = $examSyncService->getAvailableExamsForMapel($mapel->id);
        return response()->json($exams);
    }

    /**
     * Otorisasi Ketat: Hanya Guru yang Mengampu Mapel & Kelas Ini yang Boleh Menilai!
     */
    protected function authorizeTeacherForClassAndMapel(Kelas $kelas, Mapel $mapel): void
    {
        $user = Auth::user();

        // Admin dan Waka Kurikulum memiliki hak supervisi penuh
        if ($user && in_array($user->role, [User::ROLE_ADMIN, User::ROLE_WAKA_KURIKULUM])) {
            return;
        }

        // Jika Guru biasa atau Wali Kelas, validasi kepemilikan mengajar di guru_mapel_kelas
        if ($user && in_array($user->role, [User::ROLE_GURU, User::ROLE_WALI_KELAS])) {
            $guru = $user->guru;

            if (!$guru) {
                abort(403, 'Akses Ditolak: Akun Anda belum ditautkan dengan data Guru.');
            }

            $isAssigned = GuruMapelKelas::where('guru_id', $guru->id)
                ->where('kelas_id', $kelas->id)
                ->where('mapel_id', $mapel->id)
                ->exists();

            if (!$isAssigned) {
                abort(403, "Akses Ditolak: Anda bukan guru pengampu mata pelajaran [{$mapel->nama_mapel}] di kelas [{$kelas->nama_kelas}]. Anda hanya dapat menilai mata pelajaran dan kelas yang Anda ampu saja.");
            }

            return;
        }

        abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk mengisi penilaian siswa.');
    }
}
