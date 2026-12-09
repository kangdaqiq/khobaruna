@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) space-y-6 p-4 md:p-6">
        <!-- Header & Periode Akademik -->
        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Dashboard Administrator</h1>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">
                        <span class="h-2 w-2 rounded-full bg-brand-500"></span>
                        TA {{ $selectedTahunAjaran }} &bull; Semester {{ $semesterLabel }}
                    </span>
                </div>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Monitoring progres penilaian guru, status penguncian nilai, kesiapan rapor per rombel, dan sinkronisasi data.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Filter Periode Monitoring -->
                <form method="GET" action="{{ route('dashboard.admin') }}" class="flex flex-wrap items-center gap-2">
                    <select name="tahun_ajaran" onchange="this.form.submit()"
                        class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200">
                        @foreach($tahunAjaranOptions as $ta)
                            <option value="{{ $ta }}" {{ $selectedTahunAjaran === $ta ? 'selected' : '' }}>TA {{ $ta }}</option>
                        @endforeach
                    </select>
                    <select name="semester" onchange="this.form.submit()"
                        class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200">
                        <option value="1" {{ !$isGenap ? 'selected' : '' }}>Semester 1 (Ganjil)</option>
                        <option value="2" {{ $isGenap ? 'selected' : '' }}>Semester 2 (Genap)</option>
                    </select>
                </form>

                <a href="{{ route('penilaian.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800 transition">
                    <i class="fa-solid fa-list-check text-brand-500"></i>
                    <span>Supervisi Penilaian</span>
                </a>

                <a href="{{ route('admin.sync.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition">
                    <i class="fa-solid fa-rotate"></i>
                    <span>Pusat Sinkronisasi</span>
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/80 p-4 text-xs font-medium text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300 flex items-center gap-2.5">
                <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50/80 p-4 text-xs font-medium text-rose-800 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300 flex items-center gap-2.5">
                <i class="fa-solid fa-circle-exclamation text-rose-600 text-sm"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- 1. Ringkasan Master Data -->
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase">Data Guru</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-50 text-brand-500 dark:bg-brand-500/10">
                        <i class="fa-solid fa-chalkboard-user text-xs"></i>
                    </span>
                </div>
                <div class="text-2xl font-bold text-gray-800 dark:text-white">{{ number_format($counts['gurus'] ?? 0) }}</div>
                <a href="{{ route('admin.gurus.index') }}" class="mt-1.5 inline-block text-xs text-brand-500 hover:underline">Kelola Guru &rarr;</a>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase">Data Siswa</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-emerald-500 dark:bg-emerald-500/10">
                        <i class="fa-solid fa-graduation-cap text-xs"></i>
                    </span>
                </div>
                <div class="text-2xl font-bold text-gray-800 dark:text-white">{{ number_format($counts['siswas'] ?? 0) }}</div>
                <a href="{{ route('admin.siswas.index') }}" class="mt-1.5 inline-block text-xs text-emerald-500 hover:underline">Kelola Siswa &rarr;</a>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase">Rombel / Kelas</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-purple-50 text-purple-500 dark:bg-purple-500/10">
                        <i class="fa-solid fa-school text-xs"></i>
                    </span>
                </div>
                <div class="text-2xl font-bold text-gray-800 dark:text-white">{{ number_format($counts['kelases'] ?? 0) }}</div>
                <a href="{{ route('rapor.index') }}" class="mt-1.5 inline-block text-xs text-purple-500 hover:underline">Cetak Rapor &rarr;</a>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase">Mata Pelajaran</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-50 text-amber-500 dark:bg-amber-500/10">
                        <i class="fa-solid fa-book-open text-xs"></i>
                    </span>
                </div>
                <div class="text-2xl font-bold text-gray-800 dark:text-white">{{ number_format($counts['mapels'] ?? 0) }}</div>
                <a href="{{ route('admin.mapels.index') }}" class="mt-1.5 inline-block text-xs text-amber-600 dark:text-amber-400 hover:underline">Kelola Mapel &rarr;</a>
            </div>

            <div class="col-span-2 sm:col-span-1 rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase">Akun Pengguna</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-rose-50 text-rose-500 dark:bg-rose-500/10">
                        <i class="fa-solid fa-key text-xs"></i>
                    </span>
                </div>
                <div class="text-2xl font-bold text-gray-800 dark:text-white">{{ number_format($counts['users'] ?? 0) }}</div>
                <a href="{{ route('admin.users.index') }}" class="mt-1.5 inline-block text-xs text-rose-500 hover:underline">Kelola Akun &rarr;</a>
            </div>
        </div>

        <!-- 2. KPI Monitoring Progres Penilaian Semester -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- KPI 1: Progres Slot Keseluruhan -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Progres Penilaian Sekolah</span>
                    <span class="rounded-lg bg-brand-50 px-2 py-0.5 text-[11px] font-bold text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                        Sem {{ $isGenap ? '2' : '1' }}
                    </span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="text-2xl font-bold {{ $monitoring['overall_progress'] === 100 ? 'text-emerald-600 dark:text-emerald-400' : 'text-brand-600 dark:text-brand-400' }}">
                        {{ $monitoring['overall_progress'] }}%
                    </span>
                    <span class="text-xs text-gray-500 dark:text-gray-400">
                        ({{ number_format($monitoring['filled_slots']) }} / {{ number_format($monitoring['total_slots']) }} Slot)
                    </span>
                </div>
                <div class="mt-3 h-2 w-full rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                    <div class="h-full rounded-full transition-all duration-300 {{ $monitoring['overall_progress'] === 100 ? 'bg-emerald-500' : 'bg-brand-500' }}"
                        style="width: {{ $monitoring['overall_progress'] }}%"></div>
                </div>
                <div class="mt-2 text-[11px] text-gray-500 dark:text-gray-400">
                    Total {{ $monitoring['total_assignments'] }} penugasan mapel &amp; kelas
                </div>
            </div>

            <!-- KPI 2: Mapel Lengkap 100% -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Mapel Lengkap (100%)</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <i class="fa-solid fa-circle-check text-xs"></i>
                    </span>
                </div>
                <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                    {{ $monitoring['complete_count'] }} <span class="text-sm font-medium text-gray-400">/ {{ $monitoring['total_assignments'] }}</span>
                </div>
                <div class="mt-3 flex items-center justify-between text-xs">
                    <span class="text-gray-500 dark:text-gray-400">Siap kunci: <strong class="text-gray-800 dark:text-white">{{ $monitoring['ready_to_lock_count'] }}</strong></span>
                    <a href="{{ route('penilaian.index', ['progress_status' => 'complete']) }}" class="text-emerald-600 dark:text-emerald-400 font-semibold hover:underline">Lihat &rarr;</a>
                </div>
            </div>

            <!-- KPI 3: Status Kunci Nilai -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Nilai Terkunci Admin</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                        <i class="fa-solid fa-lock text-xs"></i>
                    </span>
                </div>
                <div class="text-2xl font-bold text-rose-600 dark:text-rose-400">
                    {{ $monitoring['locked_count'] }} <span class="text-sm font-medium text-gray-400">/ {{ $monitoring['total_assignments'] }}</span>
                </div>
                <div class="mt-3 flex items-center justify-between gap-2 text-xs">
                    @if($monitoring['ready_to_lock_count'] > 0)
                        <form method="POST" action="{{ route('penilaian.lock-completed') }}" onsubmit="return confirm('Kunci semua {{ $monitoring['ready_to_lock_count'] }} mapel yang sudah 100% lengkap?')">
                            @csrf
                            <button type="submit" class="rounded-lg bg-rose-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-rose-700 transition">
                                Kunci {{ $monitoring['ready_to_lock_count'] }} Siap
                            </button>
                        </form>
                    @else
                        <span class="text-gray-500 dark:text-gray-400">Terbuka: {{ $monitoring['total_assignments'] - $monitoring['locked_count'] }}</span>
                    @endif
                    <a href="{{ route('penilaian.index', ['lock_status' => 'locked']) }}" class="text-rose-600 dark:text-rose-400 font-semibold hover:underline">Filter &rarr;</a>
                </div>
            </div>

            <!-- KPI 4: Belum Lengkap & Belum Diisi -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Belum Selesai</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                        <i class="fa-solid fa-hourglass-half text-xs"></i>
                    </span>
                </div>
                <div class="text-2xl font-bold text-amber-600 dark:text-amber-400">
                    {{ $monitoring['incomplete_count'] + $monitoring['empty_count'] }}
                    <span class="text-sm font-medium text-gray-400">Mapel</span>
                </div>
                <div class="mt-3 flex items-center justify-between text-xs">
                    <span class="text-gray-500 dark:text-gray-400">
                        Proses: <strong>{{ $monitoring['incomplete_count'] }}</strong> &bull; Kosong: <strong>{{ $monitoring['empty_count'] }}</strong>
                    </span>
                    <a href="{{ route('penilaian.index', ['progress_status' => 'incomplete']) }}" class="text-amber-600 dark:text-amber-400 font-semibold hover:underline">Cek &rarr;</a>
                </div>
            </div>
        </div>

        <!-- 3. Monitoring Progres per Rombel / Kelas -->
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-gray-100 dark:border-gray-800 px-6 py-4">
                <div>
                    <h2 class="text-base font-bold text-gray-800 dark:text-white">Progres Penilaian &amp; Kesiapan Rapor per Kelas</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Rekap slot nilai mapel, status kunci, sinkronisasi presensi, dan catatan wali kelas pada TA {{ $selectedTahunAjaran }} Semester {{ $semesterLabel }}.
                    </p>
                </div>
                <a href="{{ route('rapor.index', ['tahun_ajaran' => $selectedTahunAjaran, 'semester' => $selectedSemester]) }}"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-600 dark:text-brand-400 hover:underline">
                    <i class="fa-solid fa-print"></i>
                    <span>Buka Menu Cetak Rapor</span>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs text-gray-600 dark:text-gray-400">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-800/40 text-[11px] uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400">
                            <th class="py-3 px-4 text-start">Kelas &amp; Wali Kelas</th>
                            <th class="py-3 px-3 text-center">Siswa</th>
                            <th class="py-3 px-4 text-start min-w-[210px]">Progres Slot Nilai</th>
                            <th class="py-3 px-3 text-center">Mapel Lengkap</th>
                            <th class="py-3 px-3 text-center">Terkunci</th>
                            <th class="py-3 px-3 text-center">Presensi</th>
                            <th class="py-3 px-3 text-center">Catatan Walas</th>
                            <th class="py-3 px-4 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($kelasProgress as $kp)
                            <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/30 transition">
                                <td class="py-3 px-4">
                                    <div class="font-bold text-gray-800 dark:text-white">{{ $kp->nama_kelas }}</div>
                                    <div class="text-[11px] text-gray-400 mt-0.5">Walas: {{ $kp->wali_kelas_nama }}</div>
                                </td>
                                <td class="py-3 px-3 text-center font-mono font-semibold text-gray-700 dark:text-gray-300">
                                    {{ $kp->total_siswa }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center justify-between text-[11px] mb-1">
                                        <span class="font-semibold {{ $kp->progress === 100 ? 'text-emerald-600 dark:text-emerald-400' : ($kp->progress > 0 ? 'text-brand-600 dark:text-brand-400' : 'text-gray-400') }}">
                                            {{ $kp->progress }}%
                                        </span>
                                        <span class="text-gray-400 font-mono">{{ $kp->filled_slots }}/{{ $kp->total_slots }}</span>
                                    </div>
                                    <div class="h-1.5 w-full rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                                        <div class="h-full rounded-full {{ $kp->progress === 100 ? 'bg-emerald-500' : ($kp->progress > 0 ? 'bg-brand-500' : 'bg-gray-300 dark:bg-gray-700') }}"
                                            style="width: {{ $kp->progress }}%"></div>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="inline-flex rounded-full px-2 py-0.5 font-mono text-[11px] font-semibold {{ $kp->total_mapel > 0 && $kp->complete_mapel === $kp->total_mapel ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
                                        {{ $kp->complete_mapel }}/{{ $kp->total_mapel }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-mono text-[11px] font-semibold {{ $kp->total_mapel > 0 && $kp->locked_mapel === $kp->total_mapel ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                        {{ $kp->locked_mapel }}/{{ $kp->total_mapel }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-center font-mono">
                                    <span class="{{ $kp->total_siswa > 0 && $kp->absensi_count >= $kp->total_siswa ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-gray-500' }}">
                                        {{ $kp->absensi_count }}/{{ $kp->total_siswa }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-center font-mono">
                                    <span class="{{ $kp->total_siswa > 0 && $kp->catatan_count >= $kp->total_siswa ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-gray-500' }}">
                                        {{ $kp->catatan_count }}/{{ $kp->total_siswa }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-end">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('penilaian.index', ['kelas_id' => $kp->id]) }}"
                                            class="rounded-lg border border-gray-200 dark:border-gray-700 px-2.5 py-1 text-[11px] font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                                            Nilai
                                        </a>
                                        <a href="{{ route('rapor.index', ['kelas_id' => $kp->id, 'tahun_ajaran' => $selectedTahunAjaran, 'semester' => $selectedSemester]) }}"
                                            class="rounded-lg bg-brand-50 dark:bg-brand-500/10 px-2.5 py-1 text-[11px] font-semibold text-brand-700 dark:text-brand-400 hover:bg-brand-100 dark:hover:bg-brand-500/20 transition">
                                            Rapor
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-gray-500">Belum ada data kelas terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 4. Panel Tindak Lanjut: Siap Dikunci vs Belum Lengkap -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Panel Kiri: 100% Siap Ditinjau & Dikunci -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 overflow-hidden flex flex-col">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 px-5 py-4">
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 dark:text-white flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                            <span>Siap Ditinjau &amp; Dikunci (100%)</span>
                        </h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Mapel yang seluruh slot nilai &amp; deskripsinya sudah lengkap.</p>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                        {{ $readyToLockList->count() }}
                    </span>
                </div>

                <div class="divide-y divide-gray-100 dark:divide-gray-800 flex-1">
                    @forelse($readyToLockList->take(8) as $item)
                        <div class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="rounded bg-brand-50 px-2 py-0.5 text-[10px] font-bold text-brand-700 dark:bg-brand-500/10 dark:text-brand-400">
                                        {{ $item->kelas?->nama_kelas }}
                                    </span>
                                    <span class="truncate text-xs font-bold text-gray-800 dark:text-white">
                                        {{ $item->mapel?->nama_mapel }}
                                    </span>
                                </div>
                                <div class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                                    {{ $item->guru?->nama ?? '-' }} &bull; {{ $item->filled_slots }}/{{ $item->total_slots }} Slot (100%)
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <a href="{{ route('penilaian.input', [$item->kelas_id, $item->mapel_id]) }}"
                                    class="rounded-lg border border-gray-200 dark:border-gray-700 px-2.5 py-1 text-[11px] font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                                    Tinjau
                                </a>
                                <form method="POST" action="{{ route('penilaian.toggle-lock', [$item->kelas_id, $item->mapel_id]) }}">
                                    @csrf
                                    <input type="hidden" name="locked" value="1">
                                    <button type="submit"
                                        class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-rose-700 transition">
                                        <i class="fa-solid fa-lock text-[10px]"></i>
                                        <span>Kunci</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center text-xs text-gray-400">
                            Tidak ada mapel 100% yang menunggu penguncian.
                        </div>
                    @endforelse
                </div>

                @if($readyToLockList->count() > 8)
                    <div class="border-t border-gray-100 dark:border-gray-800 px-5 py-2.5 text-end bg-gray-50/50 dark:bg-gray-800/20">
                        <a href="{{ route('penilaian.index', ['progress_status' => 'complete', 'lock_status' => 'unlocked']) }}" class="text-xs font-semibold text-brand-600 hover:underline">
                            Lihat semua {{ $readyToLockList->count() }} mapel siap kunci &rarr;
                        </a>
                    </div>
                @endif
            </div>

            <!-- Panel Kanan: Mapel Belum Lengkap (<100%) -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 overflow-hidden flex flex-col">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 px-5 py-4">
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 dark:text-white flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                            <span>Perlu Tindak Lanjut (&lt; 100%)</span>
                        </h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Diurutkan dari progres paling rendah agar mudah dipantau.</p>
                    </div>
                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">
                        {{ $needsAttentionCount }}
                    </span>
                </div>

                <div class="divide-y divide-gray-100 dark:divide-gray-800 flex-1">
                    @forelse($needsAttentionList as $item)
                        <div class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="rounded bg-gray-100 px-2 py-0.5 text-[10px] font-bold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                        {{ $item->kelas?->nama_kelas }}
                                    </span>
                                    <span class="truncate text-xs font-bold text-gray-800 dark:text-white">
                                        {{ $item->mapel?->nama_mapel }}
                                    </span>
                                </div>
                                <div class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400 truncate">
                                    {{ $item->guru?->nama ?? '-' }}
                                    @if(!empty($item->missing_components))
                                        &bull; <span class="text-amber-600 dark:text-amber-400">{{ implode(', ', $item->missing_components) }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-2.5 shrink-0">
                                <span class="font-mono text-xs font-bold {{ $item->progress > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-400' }}">
                                    {{ $item->progress }}%
                                </span>
                                <a href="{{ route('penilaian.input', [$item->kelas_id, $item->mapel_id]) }}"
                                    class="rounded-lg border border-gray-200 dark:border-gray-700 px-2.5 py-1 text-[11px] font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                                    Buka
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center text-xs text-emerald-600 font-semibold">
                            Seluruh penilaian mapel sudah lengkap 100%!
                        </div>
                    @endforelse
                </div>

                @if($needsAttentionCount > 10)
                    <div class="border-t border-gray-100 dark:border-gray-800 px-5 py-2.5 text-end bg-gray-50/50 dark:bg-gray-800/20">
                        <a href="{{ route('penilaian.index', ['progress_status' => 'incomplete']) }}" class="text-xs font-semibold text-amber-600 dark:text-amber-400 hover:underline">
                            Lihat semua {{ $needsAttentionCount }} mapel belum lengkap &rarr;
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <!-- 5. Informasi Satuan Pendidikan & Riwayat Sinkronisasi -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 lg:col-span-1">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white">Informasi Satuan Pendidikan</h3>
                    <a href="{{ route('admin.rapor-setting.index') }}" class="text-xs font-medium text-brand-500 hover:underline">Atur</a>
                </div>
                <div class="space-y-3 text-sm">
                    <div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Nama Sekolah</div>
                        <div class="font-semibold text-gray-800 dark:text-white">{{ $school->name ?? 'SMK / SMA Negeri' }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Periode Rapor Aktif</div>
                        <div class="font-medium text-gray-700 dark:text-gray-300">
                            {{ $school->tahun_ajaran ?? '-' }} &bull; Semester {{ ($school->semester ?? '2') == '1' ? '1 (Ganjil)' : '2 (Genap)' }}
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">NPSN / Kode</div>
                        <div class="text-gray-700 dark:text-gray-300">{{ $school->npsn ?? '-' }} ({{ $school->code ?? '-' }})</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Kepala Sekolah</div>
                        <div class="text-gray-700 dark:text-gray-300">{{ $school->headmaster_name ?? 'Belum Diatur' }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Status Database Sumber</div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            Terhubung (absen_jagat)
                        </span>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 lg:col-span-2">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white">Riwayat Sinkronisasi Terakhir</h3>
                    <a href="{{ route('admin.sync.index') }}" class="text-xs font-medium text-brand-500 hover:underline">Lihat Semua</a>
                </div>

                @if($recentSync->isEmpty())
                    <div class="py-8 text-center text-sm text-gray-500">
                        Belum ada riwayat sinkronisasi data.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-start text-xs text-gray-600 dark:text-gray-400">
                            <thead>
                                <tr class="border-b border-gray-100 dark:border-gray-800 text-gray-400 uppercase">
                                    <th class="py-2.5 text-start font-medium">Waktu</th>
                                    <th class="py-2.5 text-start font-medium">Sumber</th>
                                    <th class="py-2.5 text-start font-medium">Hasil Import</th>
                                    <th class="py-2.5 text-end font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach($recentSync as $log)
                                    <tr>
                                        <td class="py-2.5">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                        <td class="py-2.5 font-medium text-gray-700 dark:text-gray-300">{{ $log->source_url ?? 'Auto' }}</td>
                                        <td class="py-2.5">
                                            {{ $log->total_gurus }} Guru, {{ $log->total_siswas }} Siswa, {{ $log->total_kelases }} Kelas
                                        </td>
                                        <td class="py-2.5 text-end">
                                            @if($log->status === 'success')
                                                <span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-600 dark:bg-emerald-500/10">Sukses</span>
                                            @elseif($log->status === 'in_progress')
                                                <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-600 dark:bg-amber-500/10">Berjalan</span>
                                            @else
                                                <span class="inline-flex rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-600 dark:bg-rose-500/10">Gagal</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
