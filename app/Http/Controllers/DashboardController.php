<?php

namespace App\Http\Controllers;

use App\Models\AbsensiSiswa;
use App\Models\Guru;
use App\Models\GuruMapelKelas;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\School;
use App\Models\Siswa;
use App\Models\SyncLog;
use App\Models\TujuanPembelajaran;
use App\Models\User;
use App\Services\PenilaianProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Dispatcher utama: redirect otomatis berdasarkan role user aktif
     */
    public function index()
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        return match ($user->role) {
            User::ROLE_ADMIN => redirect()->route('dashboard.admin'),
            User::ROLE_WAKA_KURIKULUM => redirect()->route('dashboard.waka-kurikulum'),
            User::ROLE_WALI_KELAS => redirect()->route('dashboard.wali-kelas'),
            User::ROLE_GURU => redirect()->route('dashboard.guru'),
            User::ROLE_SISWA => redirect()->route('dashboard.siswa'),
            default => redirect()->route('dashboard.admin'),
        };
    }

    /**
     * 1. Dashboard Super Admin (Ringkasan Master Data + Monitoring Progres Penilaian Semester Aktif)
     */
    public function admin(Request $request, PenilaianProgressService $progressService)
    {
        $school = School::first();
        $counts = [
            'gurus' => Guru::count(),
            'siswas' => Siswa::count(),
            'kelases' => Kelas::count(),
            'mapels' => Mapel::count(),
            'users' => User::count(),
        ];

        $defaultTahunAjaran = $school->tahun_ajaran ?? '2025/2026';
        $defaultSemester = $school->semester ?? '2';
        $selectedTahunAjaran = $request->query('tahun_ajaran', $defaultTahunAjaran);
        $selectedSemester = $request->query('semester', $defaultSemester);
        $isGenap = ($selectedSemester == '2' || strtolower((string) $selectedSemester) === 'genap');
        $semesterLabel = $isGenap ? '2 (Genap)' : '1 (Ganjil)';
        $semesterVariants = $isGenap ? ['2', 'Genap'] : ['1', 'Ganjil'];

        $tahunAjaranOptions = Nilai::query()
            ->whereNotNull('tahun_ajaran')
            ->distinct()
            ->pluck('tahun_ajaran')
            ->push($defaultTahunAjaran)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        // Hitung progres penilaian per (kelas, mapel) berbasis slot komponen
        $rawAssignments = GuruMapelKelas::with(['guru', 'mapel', 'kelas.siswas'])->get();
        $assignments = $progressService->attachProgressToAssignments(
            $rawAssignments,
            $selectedTahunAjaran,
            $semesterVariants
        );

        $totalSlots = (int) $assignments->sum('total_slots');
        $filledSlots = (int) $assignments->sum('filled_slots');
        $overallProgress = 0;
        if ($totalSlots > 0) {
            $overallProgress = $filledSlots >= $totalSlots
                ? 100
                : max($filledSlots > 0 ? 1 : 0, (int) floor(($filledSlots / $totalSlots) * 100));
        }

        $monitoring = [
            'total_assignments' => $assignments->count(),
            'total_slots' => $totalSlots,
            'filled_slots' => $filledSlots,
            'overall_progress' => $overallProgress,
            'complete_count' => $assignments->where('progress', 100)->count(),
            'incomplete_count' => $assignments->filter(fn ($a) => $a->progress > 0 && $a->progress < 100)->count(),
            'empty_count' => $assignments->where('progress', 0)->count(),
            'locked_count' => $assignments->where('is_locked', true)->count(),
            'ready_to_lock_count' => $assignments->filter(fn ($a) => !$a->is_locked && $a->progress === 100 && $a->total_siswa > 0)->count(),
        ];

        // Rekap per Rombel / Kelas (nilai mapel + kunci + presensi + catatan walas)
        $assignmentsByKelas = $assignments->groupBy('kelas_id');
        $absensiByKelas = AbsensiSiswa::query()
            ->where('tahun_ajaran', $selectedTahunAjaran)
            ->whereIn('semester', $semesterVariants)
            ->get()
            ->groupBy('kelas_id');

        $kelasProgress = Kelas::with(['waliKelas', 'siswas'])
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get()
            ->map(function (Kelas $kelas) use ($assignmentsByKelas, $absensiByKelas) {
                $kAssigns = $assignmentsByKelas->get($kelas->id, collect());
                $kAbsensi = $absensiByKelas->get($kelas->id, collect());
                $totalSiswa = $kelas->siswas->count();

                $kTotalSlots = (int) $kAssigns->sum('total_slots');
                $kFilledSlots = (int) $kAssigns->sum('filled_slots');
                $kProgress = 0;
                if ($kTotalSlots > 0) {
                    $kProgress = $kFilledSlots >= $kTotalSlots
                        ? 100
                        : max($kFilledSlots > 0 ? 1 : 0, (int) floor(($kFilledSlots / $kTotalSlots) * 100));
                }

                return (object) [
                    'id' => $kelas->id,
                    'nama_kelas' => $kelas->nama_kelas,
                    'tingkat' => $kelas->tingkat,
                    'wali_kelas_nama' => $kelas->waliKelas?->nama ?? $kelas->wali_kelas_nama ?? '-',
                    'total_siswa' => $totalSiswa,
                    'total_mapel' => $kAssigns->count(),
                    'complete_mapel' => $kAssigns->where('progress', 100)->count(),
                    'locked_mapel' => $kAssigns->where('is_locked', true)->count(),
                    'total_slots' => $kTotalSlots,
                    'filled_slots' => $kFilledSlots,
                    'progress' => $kProgress,
                    'absensi_count' => $kAbsensi->count(),
                    'catatan_count' => $kAbsensi->filter(fn ($a) => !empty(trim((string) $a->catatan_wali_kelas)))->count(),
                    'p5_count' => $kAbsensi->filter(fn ($a) => !empty(trim((string) $a->catatan_kokurikuler)))->count(),
                ];
            });

        $readyToLockList = $assignments
            ->filter(fn ($a) => !$a->is_locked && $a->progress === 100 && $a->total_siswa > 0)
            ->sort(function ($a, $b) {
                $kCmp = strcmp((string) ($a->kelas?->nama_kelas ?? ''), (string) ($b->kelas?->nama_kelas ?? ''));
                return $kCmp !== 0 ? $kCmp : strcmp((string) ($a->mapel?->nama_mapel ?? ''), (string) ($b->mapel?->nama_mapel ?? ''));
            })
            ->values();

        $allIncomplete = $assignments
            ->filter(fn ($a) => $a->progress < 100)
            ->sort(function ($a, $b) {
                if ((int) $a->progress !== (int) $b->progress) {
                    return (int) $a->progress <=> (int) $b->progress;
                }
                return strcmp((string) ($a->kelas?->nama_kelas ?? ''), (string) ($b->kelas?->nama_kelas ?? ''));
            })
            ->values();

        $needsAttentionCount = $allIncomplete->count();
        $needsAttentionList = $allIncomplete->take(10);

        $recentSync = SyncLog::latest()->take(5)->get();

        return view('pages.dashboard.admin', [
            'title' => 'Dashboard Super Admin - E-Rapor',
            'school' => $school,
            'counts' => $counts,
            'selectedTahunAjaran' => $selectedTahunAjaran,
            'selectedSemester' => $selectedSemester,
            'isGenap' => $isGenap,
            'semesterLabel' => $semesterLabel,
            'tahunAjaranOptions' => $tahunAjaranOptions,
            'monitoring' => $monitoring,
            'kelasProgress' => $kelasProgress,
            'readyToLockList' => $readyToLockList,
            'needsAttentionList' => $needsAttentionList,
            'needsAttentionCount' => $needsAttentionCount,
            'recentSync' => $recentSync,
        ]);
    }

    /**
     * 2. Dashboard Waka Kurikulum
     */
    public function wakaKurikulum()
    {
        $counts = [
            'gurus' => Guru::count(),
            'siswas' => Siswa::count(),
            'kelases' => Kelas::count(),
            'mapels' => Mapel::count(),
        ];

        $kelases = Kelas::withCount('siswas')->take(10)->get();
        $mapels = Mapel::take(8)->get();

        return view('pages.dashboard.waka-kurikulum', [
            'title' => 'Dashboard Waka Kurikulum - E-Rapor',
            'counts' => $counts,
            'kelases' => $kelases,
            'mapels' => $mapels,
        ]);
    }

    /**
     * 3. Dashboard Wali Kelas
     */
    public function waliKelas(Request $request, PenilaianProgressService $progressService)
    {
        $user = Auth::user();
        $school = School::first();
        $tahunAjaran = $school->tahun_ajaran ?? '2025/2026';
        $rawSemester = $school->semester ?? '2';
        $isGenap = ($rawSemester == '2' || strtolower((string) $rawSemester) === 'genap');
        $semesterLabel = $isGenap ? 'Genap' : 'Ganjil';
        $semesterVariants = $isGenap ? ['2', 'Genap'] : ['1', 'Ganjil'];

        $guru = $user?->guru;
        if (!$guru && $user) {
            $guru = Guru::where('user_id', $user->id)->first();
            if (!$guru && $user->email) {
                $guru = Guru::where('email', $user->email)->first();
            }
        }
        if (!$guru && $user && in_array($user->role, [User::ROLE_ADMIN, User::ROLE_WAKA_KURIKULUM], true)) {
            $guru = Guru::where('is_wali_kelas', true)->first();
        }

        // Ambil SEMUA kelas binaan guru (mendukung 1 guru mengampu 2+ kelas)
        $kelasList = $guru
            ? Kelas::where(function ($q) use ($guru) {
                $q->where('wali_kelas_id', $guru->id)
                    ->orWhere('wali_kelas_nama', $guru->nama);
            })
                ->withCount('siswas')
                ->orderBy('tingkat')
                ->orderBy('nama_kelas')
                ->get()
            : collect();

        if ($kelasList->isEmpty() && $user && in_array($user->role, [User::ROLE_ADMIN, User::ROLE_WAKA_KURIKULUM], true)) {
            $kelasList = Kelas::withCount('siswas')->orderBy('tingkat')->orderBy('nama_kelas')->take(1)->get();
        }

        $selectedKelasId = $request->query('kelas_id');
        $kelas = ($selectedKelasId ? $kelasList->firstWhere('id', (int) $selectedKelasId) : null)
            ?? $kelasList->first();

        $siswas = collect();
        $totalMapel = 0;
        $persenKehadiran = null;
        $jumlahSiswaAdaAbsensi = 0;
        $catatanTerisi = 0;
        $siswaNilaiLengkap = 0;
        $totalSlotNilai = 0;
        $totalNilaiTerisi = 0;

        if ($kelas) {
            $siswas = Siswa::where('kelas_id', $kelas->id)->orderBy('nama')->get();
            $siswaIds = $siswas->pluck('id');

            $gmksByMapel = $kelas->guruMapelKelas()->get()->keyBy('mapel_id');
            $mapelIds = $gmksByMapel->keys()->values();
            $totalMapel = $mapelIds->count();

            $tpCountsByMapel = $mapelIds->isNotEmpty()
                ? TujuanPembelajaran::query()
                    ->selectRaw('mapel_id, COUNT(*) as total')
                    ->whereIn('mapel_id', $mapelIds)
                    ->where('tingkat', $kelas->tingkat)
                    ->groupBy('mapel_id')
                    ->pluck('total', 'mapel_id')
                : collect();

            $nilaiQuery = Nilai::where('kelas_id', $kelas->id)
                ->whereIn('siswa_id', $siswaIds)
                ->where('tahun_ajaran', $tahunAjaran)
                ->whereIn('semester', $semesterVariants);

            if ($mapelIds->isNotEmpty()) {
                $nilaiQuery->whereIn('mapel_id', $mapelIds);
            }

            $nilaiBySiswa = $nilaiQuery->get()->groupBy('siswa_id');

            $absensiBySiswa = AbsensiSiswa::where('kelas_id', $kelas->id)
                ->whereIn('siswa_id', $siswaIds)
                ->where('tahun_ajaran', $tahunAjaran)
                ->whereIn('semester', $semesterVariants)
                ->get()
                ->keyBy('siswa_id');

            $totalMasuk = $absensiBySiswa->sum('masuk');
            $totalHari = $absensiBySiswa->sum('total_hari');
            $jumlahSiswaAdaAbsensi = $absensiBySiswa->where('total_hari', '>', 0)->count();
            if ($totalHari > 0) {
                $persenKehadiran = round(($totalMasuk / $totalHari) * 100, 1);
            }

            $catatanTerisi = $absensiBySiswa
                ->filter(fn ($a) => !empty(trim((string) $a->catatan_wali_kelas)))
                ->count();

            foreach ($siswas as $s) {
                $siswaNilais = $nilaiBySiswa->get($s->id, collect())->keyBy('mapel_id');
                $terisiLengkap = 0;
                $studentFilledSlots = 0;

                foreach ($mapelIds as $mapelId) {
                    $gmk = $gmksByMapel->get($mapelId);
                    $bobotHarian = $gmk && isset($gmk->bobot_harian) ? (int) $gmk->bobot_harian : 50;
                    $bobotSts = $gmk && isset($gmk->bobot_sts) ? (int) $gmk->bobot_sts : 20;
                    $bobotSas = $gmk && isset($gmk->bobot_sas) ? (int) $gmk->bobot_sas : 30;
                    $tpCount = (int) ($tpCountsByMapel->get($mapelId) ?? 0);

                    $eval = $progressService->evaluateStudentRecord(
                        $siswaNilais->get($mapelId),
                        $bobotHarian > 0,
                        $tpCount,
                        $bobotSts > 0,
                        $bobotSas > 0
                    );

                    $totalSlotNilai += $eval['total_slots'];
                    $totalNilaiTerisi += $eval['filled_slots'];
                    $studentFilledSlots += $eval['filled_slots'];

                    if ($eval['is_complete']) {
                        $terisiLengkap++;
                    }
                }

                $s->nilai_terisi = $terisiLengkap;
                $s->total_mapel = $totalMapel;
                $nilaiAkhirRows = $siswaNilais->whereNotNull('nilai_akhir');
                $s->rata_rata_nilai = $nilaiAkhirRows->isNotEmpty()
                    ? round((float) $nilaiAkhirRows->avg('nilai_akhir'), 1)
                    : null;
                $s->absensi_rekap = $absensiBySiswa->get($s->id);

                if ($totalMapel === 0) {
                    $s->status_nilai = 'belum_ada_mapel';
                } elseif ($studentFilledSlots === 0) {
                    $s->status_nilai = 'belum_dinilai';
                } elseif ($terisiLengkap < $totalMapel) {
                    $s->status_nilai = 'proses';
                } else {
                    $s->status_nilai = 'lengkap';
                    $siswaNilaiLengkap++;
                }
            }
        }

        $totalSiswa = $siswas->count();
        $persenNilai = 0;
        if ($totalSlotNilai > 0) {
            $persenNilai = $totalNilaiTerisi >= $totalSlotNilai
                ? 100
                : max($totalNilaiTerisi > 0 ? 1 : 0, (int) floor(($totalNilaiTerisi / $totalSlotNilai) * 100));
        }

        if ($totalSiswa === 0 || $totalMapel === 0) {
            $statusRaporLabel = 'Belum Ada Mapel';
            $statusRaporTone = 'gray';
            $statusRaporSub = 'Belum ada pembagian mapel di kelas ini';
        } elseif ($siswaNilaiLengkap === $totalSiswa && $catatanTerisi === $totalSiswa) {
            $statusRaporLabel = 'Siap Cetak';
            $statusRaporTone = 'emerald';
            $statusRaporSub = 'Seluruh nilai & catatan sudah lengkap';
        } elseif ($siswaNilaiLengkap === $totalSiswa) {
            $statusRaporLabel = 'Nilai Lengkap';
            $statusRaporTone = 'indigo';
            $statusRaporSub = 'Tinggal melengkapi catatan wali kelas';
        } elseif ($totalNilaiTerisi > 0) {
            $statusRaporLabel = "Proses ({$persenNilai}%)";
            $statusRaporTone = 'amber';
            $statusRaporSub = "{$siswaNilaiLengkap} dari {$totalSiswa} siswa nilainya lengkap";
        } else {
            $statusRaporLabel = 'Belum Dinilai';
            $statusRaporTone = 'rose';
            $statusRaporSub = "0 dari {$totalMapel} mapel terisi";
        }

        return view('pages.dashboard.wali-kelas', [
            'title' => 'Dashboard Wali Kelas - E-Rapor',
            'school' => $school,
            'tahunAjaran' => $tahunAjaran,
            'rawSemester' => $rawSemester,
            'semesterLabel' => $semesterLabel,
            'guru' => $guru,
            'kelasList' => $kelasList,
            'kelas' => $kelas,
            'siswas' => $siswas,
            'totalMapel' => $totalMapel,
            'persenKehadiran' => $persenKehadiran,
            'jumlahSiswaAdaAbsensi' => $jumlahSiswaAdaAbsensi,
            'catatanTerisi' => $catatanTerisi,
            'siswaNilaiLengkap' => $siswaNilaiLengkap,
            'totalSiswaBinaanSemuaKelas' => $kelasList->sum('siswas_count'),
            'statusRaporLabel' => $statusRaporLabel,
            'statusRaporTone' => $statusRaporTone,
            'statusRaporSub' => $statusRaporSub,
        ]);
    }

    /**
     * 4. Dashboard Guru Mata Pelajaran
     */
    public function guru()
    {
        $user = Auth::user();
        $guru = $user?->guru ?? Guru::first();

        // Ambil penugasan mengajar riil guru yang login
        $assignments = $guru
            ? GuruMapelKelas::with(['kelas.siswas', 'mapel'])->where('guru_id', $guru->id)->get()
            : collect();

        $kelasesCount = $assignments->pluck('kelas_id')->unique()->count();
        $mapelsCount = $assignments->pluck('mapel_id')->unique()->count();
        $totalSiswa = $assignments->sum(fn($a) => $a->kelas?->siswas->count() ?? 0);

        return view('pages.dashboard.guru', [
            'title' => 'Dashboard Guru Mapel - E-Rapor',
            'guru' => $guru,
            'assignments' => $assignments,
            'kelasesCount' => $kelasesCount,
            'mapelsCount' => $mapelsCount,
            'totalSiswa' => $totalSiswa,
        ]);
    }

    /**
     * 5. Dashboard Siswa
     */
    public function siswa()
    {
        $user = Auth::user();
        $siswa = $user?->siswa ?? Siswa::with('kelas')->first();

        return view('pages.dashboard.siswa', [
            'title' => 'Dashboard Siswa - E-Rapor',
            'siswa' => $siswa,
        ]);
    }
}
