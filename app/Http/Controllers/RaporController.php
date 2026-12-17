<?php

namespace App\Http\Controllers;

use App\Models\AbsensiSiswa;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\School;
use App\Models\Siswa;
use App\Services\LegerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RaporController extends Controller
{
    /**
     * Dashboard / Halaman Pemilihan Cetak Rapor
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $isWalas = $user->isWaliKelas();
        $isAdminOrWaka = $user->isAdmin() || $user->isWakaKurikulum();

        // Cek otorisasi: Guru mapel murni tanpa tugas walas dilarang akses
        if (!$isAdminOrWaka && !$isWalas) {
            return redirect()->route('dashboard')->with('error', 'Akses cetak rapor hanya diperuntukkan bagi Wali Kelas, Waka Kurikulum, dan Administrator.');
        }

        $school = School::first();
        $currentSemester = $request->query('semester', $school->semester ?? '2');
        $currentTahunAjaran = $request->query('tahun_ajaran', $school->tahun_ajaran ?? '2025/2026');
        $semesterVariants = ($currentSemester == '2' || strtolower($currentSemester) === 'genap') ? ['2', 'Genap'] : ['1', 'Ganjil'];

        // Ambil daftar kelas yang bisa diakses
        if ($isWalas && !$isAdminOrWaka) {
            $kelasList = $user->guru ? $user->guru->kelasWali : collect();
            if ($kelasList->isEmpty() && $user->guru) {
                $kelasList = Kelas::where('wali_kelas_id', $user->guru->id)
                    ->orWhere('wali_kelas_nama', $user->guru->nama)
                    ->get();
            }
        } else {
            $kelasList = Kelas::with('waliKelas')->orderBy('tingkat')->orderBy('nama_kelas')->get();
        }

        // Tentukan kelas aktif
        $selectedKelasId = $request->query('kelas_id', $kelasList->first()?->id);
        $selectedKelas = $kelasList->firstWhere('id', $selectedKelasId) ?? $kelasList->first();

        $siswas = collect();
        $summary = [
            'total_siswa' => 0,
            'mapel_count' => 0,
            'completed_grades' => 0,
        ];

        if ($selectedKelas) {
            // Ambil siswa di kelas ini beserta nilai dan absensi
            $siswas = Siswa::where('kelas_id', $selectedKelas->id)
                ->orderBy('nama')
                ->get();

            $summary['total_siswa'] = $siswas->count();

            // Hitung mapel unik yang diajarkan di kelas ini
            $mapelIds = $selectedKelas->guruMapelKelas()->pluck('mapel_id')->unique();
            $summary['mapel_count'] = $mapelIds->count();

            // Load absensi untuk siswa di kelas ini khusus semester & tahun ajaran yang dipilih
            $absensiMap = $this->buildMergedAbsensiMap($siswas->pluck('id')->all(), $currentTahunAjaran, $semesterVariants);

            // Load penilaian untuk rekap khusus semester & tahun ajaran yang dipilih
            $penilaianMap = Nilai::whereIn('siswa_id', $siswas->pluck('id'))
                ->where('tahun_ajaran', $currentTahunAjaran)
                ->whereIn('semester', $semesterVariants)
                ->get()
                ->groupBy('siswa_id');

            foreach ($siswas as $siswa) {
                $siswa->absensi = $absensiMap->get($siswa->id);
                $siswaPenilaian = $penilaianMap->get($siswa->id, collect());
                $siswa->total_nilai_terisi = $siswaPenilaian->whereNotNull('nilai_akhir')->count();
                $siswa->total_capaian_terisi = $siswaPenilaian->filter(fn($p) => !empty($p->capaian_kompetensi))->count();
                $siswa->rata_rata_akhir = $siswaPenilaian->avg('nilai_akhir') ? round($siswaPenilaian->avg('nilai_akhir'), 1) : null;
            }
        }

        return view('pages.rapor.index', [
            'title' => 'Cetak Laporan Hasil Belajar (Rapor Siswa)',
            'school' => $school,
            'currentSemester' => $currentSemester,
            'currentTahunAjaran' => $currentTahunAjaran,
            'kelasList' => $kelasList,
            'selectedKelas' => $selectedKelas,
            'siswas' => $siswas,
            'summary' => $summary,
            'isWalas' => $isWalas,
            'isAdminOrWaka' => $isAdminOrWaka,
        ]);
    }

    /**
     * Tampilan Cetak Rapor (Presisi 100% Mengikuti Standar contoh rapor.pdf)
     */
    public function print(Request $request)
    {
        $user = Auth::user();
        $isAdminOrWaka = $user->isAdmin() || $user->isWakaKurikulum();
        $isWalas = $user->isWaliKelas();

        if (!$isAdminOrWaka && !$isWalas) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencetak dokumen rapor.');
        }

        $school = School::first();
        if (!$school) {
            return redirect()->route('dashboard')->with('error', 'Data identitas sekolah belum disinkronkan.');
        }

        $kelasId = $request->query('kelas_id');
        $siswaId = $request->query('siswa_id');

        if (!$kelasId && !$siswaId) {
            return redirect()->route('rapor.index')->with('error', 'Silakan pilih kelas atau peserta didik yang ingin dicetak.');
        }

        if ($siswaId) {
            $siswa = Siswa::with('kelas.waliKelas')->findOrFail($siswaId);
            $kelas = $siswa->kelas;
            $siswas = collect([$siswa]);
        } else {
            $kelas = Kelas::with('waliKelas')->findOrFail($kelasId);
            $siswas = Siswa::where('kelas_id', $kelas->id)->orderBy('nama')->get();
        }

        // Keamanan: Jika Walas, pastikan kelas yang dicetak adalah kelas binaannya
        if ($isWalas && !$isAdminOrWaka) {
            $waliGuru = $user->guru;
            $waliKelasIds = $waliGuru ? $waliGuru->kelasWali->pluck('id')->toArray() : [];
            if ($kelas->wali_kelas_id !== $waliGuru?->id && !in_array($kelas->id, $waliKelasIds) && $kelas->wali_kelas_nama !== $waliGuru?->nama) {
                abort(403, 'Anda hanya diperbolehkan mencetak rapor untuk rombel kelas perwalian Anda sendiri.');
            }
        }

        // Ambil wali kelas guru dan signature
        $waliKelas = $kelas->waliKelas;
        if (!$waliKelas && $kelas->wali_kelas_nama) {
            $waliKelas = Guru::where('nama', $kelas->wali_kelas_nama)->first();
        }

        // Ambil seluruh mapel yang terdaftar di kelas ini
        $mapelIds = $kelas->guruMapelKelas()->pluck('mapel_id')->unique();
        $mapels = Mapel::whereIn('id', $mapelIds)->get();

        // Jika belum ada mapping guruMapelKelas, fallback ambil mapel dari tabel penilaian atau semua mapel sekolah
        if ($mapels->isEmpty()) {
            $mapelsInPenilaian = Nilai::whereIn('siswa_id', $siswas->pluck('id'))->pluck('mapel_id')->unique();
            if ($mapelsInPenilaian->isNotEmpty()) {
                $mapels = Mapel::whereIn('id', $mapelsInPenilaian)->get();
            } else {
                $mapels = Mapel::where('school_id', $school->id)->get();
            }
        }

        // Kelompokkan mapel sesuai kolom `kelompok` di master Mapel (Umum, C1, C2, C3, Muatan Lokal),
        // dengan fallback kata kunci nama_mapel jika kelompok masih 'Kejuruan' umum atau kosong.
        $groupedMapels = [
            'umum' => collect(),
            'c1' => collect(),
            'c2' => collect(),
            'c3' => collect(),
            'mulok' => collect(),
        ];

        foreach ($mapels as $m) {
            $kelompok = strtolower(trim($m->kelompok ?? ''));
            $nama = strtolower($m->nama_mapel);

            if (in_array($kelompok, ['muatan lokal', 'mulok'])) {
                $groupedMapels['mulok']->push($m);
            } elseif ($kelompok === 'c1') {
                $groupedMapels['c1']->push($m);
            } elseif ($kelompok === 'c2') {
                $groupedMapels['c2']->push($m);
            } elseif ($kelompok === 'c3') {
                $groupedMapels['c3']->push($m);
            } elseif ($kelompok === 'umum') {
                $groupedMapels['umum']->push($m);
            } elseif ($kelompok === 'kejuruan') {
                if (str_contains($nama, 'c3') || str_contains($nama, 'konsentrasi') || str_contains($nama, 'kompetensi keahlian') || str_contains($nama, 'produk kreatif') || str_contains($nama, 'pkk') || str_contains($nama, 'pkl')) {
                    $groupedMapels['c3']->push($m);
                } else {
                    $groupedMapels['c2']->push($m);
                }
            } elseif (str_contains($nama, 'lampung') || str_contains($nama, 'daerah') || str_contains($nama, 'muatan lokal')) {
                $groupedMapels['mulok']->push($m);
            } elseif (str_contains($nama, 'produk kreatif') || str_contains($nama, 'pkk') || str_contains($nama, 'pkl') || str_contains($nama, 'konsentrasi') || str_contains($nama, 'kompetensi keahlian')) {
                $groupedMapels['c3']->push($m);
            } elseif (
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
                str_contains($nama, 'bengkel') ||
                str_contains($nama, 'injeksi')
            ) {
                $groupedMapels['c2']->push($m);
            } else {
                $groupedMapels['umum']->push($m);
            }
        }

        // Urutkan mapel umum sesuai standar urutan Kurikulum Merdeka resmi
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

        $getPriority = function($m) use ($orderMap) {
            $nama = strtolower($m->nama_mapel);
            foreach ($orderMap as $key => $prio) {
                if (str_contains($nama, $key)) return $prio;
            }
            return 99;
        };

        $groupedMapels['umum'] = $groupedMapels['umum']->sortBy($getPriority)->values();
        $groupedMapels['c1'] = $groupedMapels['c1']->sortBy('nama_mapel')->values();
        $groupedMapels['c2'] = $groupedMapels['c2']->sortBy('nama_mapel')->values();
        $groupedMapels['c3'] = $groupedMapels['c3']->sortBy('nama_mapel')->values();
        $groupedMapels['mulok'] = $groupedMapels['mulok']->sortBy('nama_mapel')->values();

        $selectedTahunAjaran = $request->query('tahun_ajaran', $school->tahun_ajaran ?? '2025/2026');
        $selectedSemester = $request->query('semester', $school->semester ?? '2');
        $semesterVariants = ($selectedSemester == '2' || strtolower($selectedSemester) === 'genap') ? ['2', 'Genap'] : ['1', 'Ganjil'];

        // Load Penilaian & Absensi untuk seluruh siswa yang dicetak sesuai periode akademik yang dipilih
        $penilaians = Nilai::whereIn('siswa_id', $siswas->pluck('id'))
            ->where('tahun_ajaran', $selectedTahunAjaran)
            ->whereIn('semester', $semesterVariants)
            ->get()
            ->groupBy('siswa_id');

        $absensis = $this->buildMergedAbsensiMap($siswas->pluck('id')->all(), $selectedTahunAjaran, $semesterVariants);

        return view('pages.rapor.print', [
            'school' => $school,
            'kelas' => $kelas,
            'waliKelas' => $waliKelas,
            'siswas' => $siswas,
            'groupedMapels' => $groupedMapels,
            'penilaians' => $penilaians,
            'absensis' => $absensis,
            'selectedTahunAjaran' => $selectedTahunAjaran,
            'selectedSemester' => $selectedSemester,
            'hideSignature' => $request->boolean('hide_signature', false),
        ]);
    }

    /**
     * Tampilan Cetak Pelengkap Rapor (Cover, Identitas Sekolah, Identitas Murid, Pindah Sekolah Keluar & Masuk)
     */
    public function printPelengkap(Request $request)
    {
        $user = Auth::user();
        $isAdminOrWaka = $user->isAdmin() || $user->isWakaKurikulum();
        $isWalas = $user->isWaliKelas();

        if (!$isAdminOrWaka && !$isWalas) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencetak pelengkap rapor.');
        }

        $school = School::first();
        if (!$school) {
            return redirect()->route('dashboard')->with('error', 'Data identitas sekolah belum disinkronkan.');
        }

        $kelasId = $request->query('kelas_id');
        $siswaId = $request->query('siswa_id');

        if (!$kelasId && !$siswaId) {
            return redirect()->route('rapor.index')->with('error', 'Silakan pilih kelas atau peserta didik yang ingin dicetak.');
        }

        if ($siswaId) {
            $siswa = Siswa::with('kelas')->findOrFail($siswaId);
            $kelas = $siswa->kelas;
            $siswas = collect([$siswa]);
        } else {
            $kelas = Kelas::findOrFail($kelasId);
            $siswas = Siswa::where('kelas_id', $kelas->id)->orderBy('nama')->get();
        }

        if ($isWalas && !$isAdminOrWaka && $kelas) {
            $waliGuru = $user->guru;
            $waliKelasIds = $waliGuru ? $waliGuru->kelasWali->pluck('id')->toArray() : [];
            if ($kelas->wali_kelas_id !== $waliGuru?->id && !in_array($kelas->id, $waliKelasIds) && $kelas->wali_kelas_nama !== $waliGuru?->nama) {
                abort(403, 'Anda hanya diperbolehkan mencetak pelengkap rapor untuk rombel kelas perwalian Anda sendiri.');
            }
        }

        return view('pages.rapor.print-pelengkap', [
            'school' => $school,
            'kelas' => $kelas,
            'siswas' => $siswas,
        ]);
    }

    /**
     * Perbarui Identitas Murid untuk Pelengkap Rapor
     */
    public function updateIdentitas(Request $request, $siswaId)
    {
        $siswa = Siswa::with('kelas')->findOrFail($siswaId);
        $user = Auth::user();
        $isAdminOrWaka = $user->isAdmin() || $user->isWakaKurikulum();
        $isWalas = $user->isWaliKelas();

        if (!$isAdminOrWaka && !$isWalas) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'nis' => 'nullable|string|max:50',
            'nisn' => 'nullable|string|max:50',
            'tempat_lahir' => 'nullable|string|max:120',
            'tgl_lahir' => 'nullable|string|max:50',
            'jenis_kelamin' => 'nullable|string|max:30',
            'agama' => 'nullable|string|max:50',
            'status_keluarga' => 'nullable|string|max:80',
            'anak_ke' => 'nullable|string|max:20',
            'alamat' => 'nullable|string|max:500',
            'no_wa' => 'nullable|string|max:30',
            'sekolah_asal' => 'nullable|string|max:150',
            'diterima_di_kelas' => 'nullable|string|max:80',
            'diterima_tanggal' => 'nullable|date',
            'nama_ayah' => 'nullable|string|max:150',
            'nama_ibu' => 'nullable|string|max:150',
            'alamat_ortu' => 'nullable|string|max:500',
            'wa_ortu' => 'nullable|string|max:30',
            'pekerjaan_ayah' => 'nullable|string|max:120',
            'pekerjaan_ibu' => 'nullable|string|max:120',
            'nama_wali' => 'nullable|string|max:150',
            'alamat_wali' => 'nullable|string|max:500',
            'telp_wali' => 'nullable|string|max:30',
            'pekerjaan_wali' => 'nullable|string|max:120',
            'foto' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            $file = $request->file('foto');
            $fileName = 'siswa_' . $siswa->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('siswa-photos', $fileName, 'public');
            $validated['foto'] = '/storage/' . $path;
        } else {
            unset($validated['foto']);
        }

        $siswa->update($validated);

        return back()->with('success', "Identitas murid {$siswa->nama} untuk pelengkap rapor berhasil disimpan.");
    }

    /**
     * Update Catatan Wali Kelas, Kokurikuler (P5), & Keterangan Kenaikan Kelas Siswa
     */
    public function updateCatatan(Request $request, $siswaId)
    {
        $siswa = Siswa::with('kelas')->findOrFail($siswaId);
        $user = Auth::user();
        $isAdminOrWaka = $user->isAdmin() || $user->isWakaKurikulum();
        $isWalas = $user->isWaliKelas();

        if (!$isAdminOrWaka && !$isWalas) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'catatan_wali_kelas' => 'nullable|string|max:1000',
            'catatan_kokurikuler' => 'nullable|string|max:2000',
            'kenaikan_kelas' => 'nullable|string|max:200',
        ]);

        $school = School::first();
        $semester = $request->input('semester', $school->semester ?? '2');
        $tahunAjaran = $request->input('tahun_ajaran', $school->tahun_ajaran ?? '2025/2026');

        $absensi = $this->findOrCreateAbsensiForSemester($school->id, $siswa->id, $tahunAjaran, $semester);

        $absensi->kelas_id = $siswa->kelas_id;
        $absensi->catatan_wali_kelas = $validated['catatan_wali_kelas'];
        $absensi->catatan_kokurikuler = $validated['catatan_kokurikuler'];
        $absensi->kenaikan_kelas = $validated['kenaikan_kelas'];
        if (!$absensi->exists) {
            $absensi->masuk = 0;
            $absensi->sakit = 0;
            $absensi->izin = 0;
            $absensi->alpha = 0;
            $absensi->bolos = 0;
        }
        $absensi->save();

        return back()->with('success', "Catatan rapor dan kokurikuler untuk {$siswa->nama} berhasil disimpan.");
    }

    /**
     * Terapkan Catatan Kokurikuler (P5) Secara Massal ke Seluruh Siswa Rombel
     */
    public function updateKokurikulerMassal(Request $request, $kelasId)
    {
        $kelas = Kelas::findOrFail($kelasId);
        $user = Auth::user();
        $isAdminOrWaka = $user->isAdmin() || $user->isWakaKurikulum();
        $isWalas = $user->isWaliKelas();

        if (!$isAdminOrWaka && !$isWalas) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'narasi_kokurikuler' => 'required|string|max:3000',
        ]);

        $school = School::first();
        $siswas = Siswa::where('kelas_id', $kelas->id)->get();
        $semester = $request->input('semester', $school->semester ?? '2');
        $tahunAjaran = $request->input('tahun_ajaran', $school->tahun_ajaran ?? '2025/2026');

        foreach ($siswas as $siswa) {
            $absensi = $this->findOrCreateAbsensiForSemester($school->id, $siswa->id, $tahunAjaran, $semester);

            $absensi->kelas_id = $kelas->id;
            $absensi->catatan_kokurikuler = $validated['narasi_kokurikuler'];
            if (!$absensi->exists) {
                $absensi->masuk = 0;
                $absensi->sakit = 0;
                $absensi->izin = 0;
                $absensi->alpha = 0;
                $absensi->bolos = 0;
            }
            $absensi->save();
        }

        return back()->with('success', "Catatan projek kokurikuler (P5) berhasil diterapkan ke seluruh {$siswas->count()} peserta didik kelas {$kelas->nama_kelas}.");
    }

    /**
     * Halaman Leger Nilai per Kelas (Interactive Matrix + Filter Periode)
     */
    public function leger(Request $request, LegerService $legerService)
    {
        $user = Auth::user();
        $isWalas = $user->isWaliKelas();
        $isAdminOrWaka = $user->isAdmin() || $user->isWakaKurikulum();

        if (!$isAdminOrWaka && !$isWalas) {
            return redirect()->route('dashboard')->with('error', 'Akses leger nilai hanya diperuntukkan bagi Wali Kelas, Waka Kurikulum, dan Administrator.');
        }

        $school = School::first();
        if (!$school) {
            return redirect()->route('dashboard')->with('error', 'Data identitas sekolah belum disinkronkan.');
        }

        $kelasList = $this->getAccessibleKelases($user, $isWalas, $isAdminOrWaka);
        $selectedKelasId = $request->query('kelas_id');
        if ($selectedKelasId && $isWalas && !$isAdminOrWaka && !$kelasList->contains('id', (int) $selectedKelasId)) {
            abort(403, 'Anda hanya diperbolehkan mengakses leger nilai untuk kelas perwalian Anda sendiri.');
        }
        $selectedKelas = ($selectedKelasId ? $kelasList->firstWhere('id', (int) $selectedKelasId) : null) ?? $kelasList->first();

        $defaultTahunAjaran = $school->tahun_ajaran ?? '2025/2026';
        $defaultSemester = $school->semester ?? '2';
        $currentTahunAjaran = $request->query('tahun_ajaran', $defaultTahunAjaran);
        $currentSemester = $request->query('semester', $defaultSemester);

        $tahunAjaranOptions = Nilai::query()
            ->whereNotNull('tahun_ajaran')
            ->distinct()
            ->pluck('tahun_ajaran')
            ->push($defaultTahunAjaran)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $leger = $selectedKelas
            ? $legerService->buildForKelas($selectedKelas, $school, $currentTahunAjaran, $currentSemester)
            : null;

        return view('pages.rapor.leger', [
            'title' => 'Leger Nilai per Kelas - E-Rapor',
            'school' => $school,
            'kelasList' => $kelasList,
            'selectedKelas' => $selectedKelas,
            'currentTahunAjaran' => $currentTahunAjaran,
            'currentSemester' => $currentSemester,
            'tahunAjaranOptions' => $tahunAjaranOptions,
            'leger' => $leger,
            'isWalas' => $isWalas,
            'isAdminOrWaka' => $isAdminOrWaka,
        ]);
    }

    /**
     * Tampilan Cetak Leger Nilai per Kelas (A4 / F4 Landscape)
     */
    public function printLeger(Request $request, LegerService $legerService)
    {
        $user = Auth::user();
        $isWalas = $user->isWaliKelas();
        $isAdminOrWaka = $user->isAdmin() || $user->isWakaKurikulum();

        if (!$isAdminOrWaka && !$isWalas) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencetak leger nilai.');
        }

        $school = School::first();
        if (!$school) {
            return redirect()->route('dashboard')->with('error', 'Data identitas sekolah belum disinkronkan.');
        }

        $kelasId = $request->query('kelas_id');
        if (!$kelasId) {
            return redirect()->route('rapor.leger')->with('error', 'Silakan pilih kelas terlebih dahulu.');
        }

        $kelas = Kelas::with('waliKelas')->findOrFail($kelasId);
        if ($isWalas && !$isAdminOrWaka) {
            $kelasList = $this->getAccessibleKelases($user, $isWalas, $isAdminOrWaka);
            if (!$kelasList->contains('id', $kelas->id)) {
                abort(403, 'Anda hanya diperbolehkan mencetak leger nilai kelas perwalian Anda sendiri.');
            }
        }

        $tahunAjaran = $request->query('tahun_ajaran', $school->tahun_ajaran ?? '2025/2026');
        $semester = $request->query('semester', $school->semester ?? '2');
        $leger = $legerService->buildForKelas($kelas, $school, $tahunAjaran, $semester);

        return view('pages.rapor.leger-print', array_merge($leger, [
            'title' => "Cetak Leger Nilai {$kelas->nama_kelas}",
        ]));
    }

    /**
     * Export Leger Nilai per Kelas ke Excel (.xls)
     */
    public function exportLeger(Request $request, LegerService $legerService)
    {
        $user = Auth::user();
        $isWalas = $user->isWaliKelas();
        $isAdminOrWaka = $user->isAdmin() || $user->isWakaKurikulum();

        if (!$isAdminOrWaka && !$isWalas) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengekspor leger nilai.');
        }

        $school = School::first();
        if (!$school) {
            return redirect()->route('dashboard')->with('error', 'Data identitas sekolah belum disinkronkan.');
        }

        $kelasId = $request->query('kelas_id');
        if (!$kelasId) {
            return redirect()->route('rapor.leger')->with('error', 'Silakan pilih kelas terlebih dahulu.');
        }

        $kelas = Kelas::with('waliKelas')->findOrFail($kelasId);
        if ($isWalas && !$isAdminOrWaka) {
            $kelasList = $this->getAccessibleKelases($user, $isWalas, $isAdminOrWaka);
            if (!$kelasList->contains('id', $kelas->id)) {
                abort(403, 'Anda hanya diperbolehkan mengekspor leger nilai kelas perwalian Anda sendiri.');
            }
        }

        $tahunAjaran = $request->query('tahun_ajaran', $school->tahun_ajaran ?? '2025/2026');
        $semester = $request->query('semester', $school->semester ?? '2');
        $leger = $legerService->buildForKelas($kelas, $school, $tahunAjaran, $semester);

        $safeKelas = preg_replace('/[^A-Za-z0-9_-]+/', '_', $kelas->nama_kelas);
        $safeTahun = str_replace(['/', ' '], '-', $tahunAjaran);
        $semNum = $leger['isGenap'] ? '2' : '1';
        $filename = "Leger_Nilai_{$safeKelas}_TA_{$safeTahun}_Sem{$semNum}.xls";

        return response()
            ->view('pages.rapor.leger-export', $leger)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"")
            ->header('Cache-Control', 'max-age=0');
    }

    /**
     * Ambil daftar kelas yang boleh diakses user (Admin/Waka: semua, Wali Kelas: kelas binaan)
     */
    private function getAccessibleKelases($user, bool $isWalas, bool $isAdminOrWaka)
    {
        if ($isWalas && !$isAdminOrWaka) {
            $kelasList = $user->guru ? $user->guru->kelasWali : collect();
            if ($kelasList->isEmpty() && $user->guru) {
                $kelasList = Kelas::where('wali_kelas_id', $user->guru->id)
                    ->orWhere('wali_kelas_nama', $user->guru->nama)
                    ->orderBy('tingkat')
                    ->orderBy('nama_kelas')
                    ->get();
            }
            return $kelasList;
        }

        return Kelas::with('waliKelas')->orderBy('tingkat')->orderBy('nama_kelas')->get();
    }

    /**
     * Ambil map AbsensiSiswa per siswa_id, menggabungkan data jika ada duplikat varian semester ('1' vs 'Ganjil', '2' vs 'Genap')
     */
    private function buildMergedAbsensiMap(array $siswaIds, string $tahunAjaran, array $semesterVariants)
    {
        if (empty($siswaIds)) {
            return collect();
        }

        return AbsensiSiswa::whereIn('siswa_id', $siswaIds)
            ->where('tahun_ajaran', $tahunAjaran)
            ->whereIn('semester', $semesterVariants)
            ->orderByDesc('total_hari')
            ->orderByDesc('id')
            ->get()
            ->groupBy('siswa_id')
            ->map(function ($rows) {
                if ($rows->count() === 1) {
                    return $rows->first();
                }

                // Pilih baris yang memiliki data absensi (total_hari/masuk/sakit/izin/alpha > 0) sebagai basis
                $attendanceRow = $rows->first(fn($r) => ($r->total_hari > 0 || $r->masuk > 0 || $r->sakit > 0 || $r->izin > 0 || $r->alpha > 0)) ?? $rows->first();
                $merged = clone $attendanceRow;

                // Lengkapi catatan_wali_kelas, catatan_kokurikuler, kenaikan_kelas dari baris lain jika kosong di basis
                foreach ($rows as $r) {
                    if (empty($merged->catatan_wali_kelas) && !empty($r->catatan_wali_kelas)) {
                        $merged->catatan_wali_kelas = $r->catatan_wali_kelas;
                    }
                    if (empty($merged->catatan_kokurikuler) && !empty($r->catatan_kokurikuler)) {
                        $merged->catatan_kokurikuler = $r->catatan_kokurikuler;
                    }
                    if (empty($merged->kenaikan_kelas) && !empty($r->kenaikan_kelas)) {
                        $merged->kenaikan_kelas = $r->kenaikan_kelas;
                    }
                }

                return $merged;
            });
    }

    /**
     * Cari record AbsensiSiswa yang cocok dengan varian semester ('1'/'Ganjil' atau '2'/'Genap'), atau buat baru dengan format kanonik ('Ganjil'/'Genap')
     */
    private function findOrCreateAbsensiForSemester(int $schoolId, int $siswaId, string $tahunAjaran, string $rawSemester): AbsensiSiswa
    {
        $isGenap = ($rawSemester == '2' || strtolower($rawSemester) === 'genap');
        $variants = $isGenap ? ['2', 'Genap'] : ['1', 'Ganjil'];
        $canonical = $isGenap ? 'Genap' : 'Ganjil';

        $existing = AbsensiSiswa::where('school_id', $schoolId)
            ->where('siswa_id', $siswaId)
            ->where('tahun_ajaran', $tahunAjaran)
            ->whereIn('semester', $variants)
            ->orderByDesc('total_hari')
            ->orderByDesc('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        return new AbsensiSiswa([
            'school_id' => $schoolId,
            'siswa_id' => $siswaId,
            'tahun_ajaran' => $tahunAjaran,
            'semester' => $canonical,
        ]);
    }
}
