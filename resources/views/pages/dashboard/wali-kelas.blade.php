@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6">
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Dashboard Wali Kelas</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Kelas Binaan:
                    <strong class="text-brand-600 dark:text-brand-400">
                        {{ $kelasList->isNotEmpty() ? $kelasList->pluck('nama_kelas')->join(', ') : 'Belum Ditugaskan' }}
                    </strong>
                    | Wali Kelas: <strong>{{ $guru->nama ?? auth()->user()->name }}</strong>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    Semester {{ $semesterLabel }} {{ $tahunAjaran }}
                </span>
            </div>
        </div>

        @if($kelasList->count() > 1)
            <!-- Switcher Kelas Binaan (Jika 1 Guru Mengampu > 1 Kelas) -->
            <div class="mb-6 flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 me-1">Pilih Kelas Binaan:</span>
                @foreach($kelasList as $kItem)
                    @php $isActiveKelas = $kelas && $kelas->id === $kItem->id; @endphp
                    <a href="{{ route('dashboard.wali-kelas', ['kelas_id' => $kItem->id]) }}"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold transition border {{ $isActiveKelas ? 'bg-brand-600 text-white border-brand-600 shadow-theme-xs' : 'bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800' }}">
                        <i class="fa-solid fa-chalkboard-user text-[11px]"></i>
                        <span>{{ $kItem->nama_kelas }}</span>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $isActiveKelas ? 'bg-white/20 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400' }}">
                            {{ $kItem->siswas_count }} siswa
                        </span>
                    </a>
                @endforeach
            </div>
        @endif

        <!-- Metric Stat Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <span class="text-xs font-semibold text-gray-500 uppercase">Siswa Kelas {{ $kelas->nama_kelas ?? 'Binaan' }}</span>
                <div class="mt-2 text-2xl font-bold text-gray-800 dark:text-white">{{ $siswas->count() }} Siswa</div>
                <div class="mt-2 text-xs text-brand-500">
                    @if($kelasList->count() > 1)
                        Total {{ $totalSiswaBinaanSemuaKelas }} siswa di {{ $kelasList->count() }} kelas binaan
                    @else
                        Total terdaftar di kelas
                    @endif
                </div>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <span class="text-xs font-semibold text-gray-500 uppercase">Rekap Presensi</span>
                @if($persenKehadiran !== null)
                    <div class="mt-2 text-2xl font-bold {{ $persenKehadiran >= 85 ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                        {{ $persenKehadiran }}%
                    </div>
                    <div class="mt-2 text-xs text-gray-500">
                        {{ $jumlahSiswaAdaAbsensi }}/{{ $siswas->count() }} siswa terdata kehadiran
                    </div>
                @else
                    <div class="mt-2 text-2xl font-bold text-gray-400 dark:text-gray-500">Belum Ditarik</div>
                    <div class="mt-2 text-xs text-gray-500">Menunggu sinkronisasi absensi</div>
                @endif
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <span class="text-xs font-semibold text-gray-500 uppercase">Catatan Wali Kelas</span>
                <div class="mt-2 text-2xl font-bold {{ $siswas->count() > 0 && $catatanTerisi >= $siswas->count() ? 'text-emerald-600 dark:text-emerald-400' : ($catatanTerisi > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-500 dark:text-gray-400') }}">
                    {{ $catatanTerisi }} / {{ $siswas->count() }}
                </div>
                <div class="mt-2 text-xs text-gray-500">
                    @if($siswas->count() > 0 && $catatanTerisi >= $siswas->count())
                        Semua catatan siswa terisi
                    @elseif($catatanTerisi > 0)
                        Sebagian catatan siswa terisi
                    @else
                        Belum ada catatan yang diisi
                    @endif
                </div>
            </div>

            @php
                $statusColorClass = match($statusRaporTone) {
                    'emerald' => 'text-emerald-600 dark:text-emerald-400',
                    'indigo' => 'text-indigo-600 dark:text-indigo-400',
                    'amber' => 'text-amber-600 dark:text-amber-400',
                    'rose' => 'text-rose-600 dark:text-rose-400',
                    default => 'text-gray-500 dark:text-gray-400',
                };
            @endphp
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <span class="text-xs font-semibold text-gray-500 uppercase">Status Penilaian &amp; Rapor</span>
                <div class="mt-2 text-2xl font-bold {{ $statusColorClass }}">{{ $statusRaporLabel }}</div>
                <div class="mt-2 text-xs text-gray-500">{{ $statusRaporSub }}</div>
            </div>
        </div>

        <!-- Tabel Siswa Kelas Binaan -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 mb-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-4">
                <div>
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white">Daftar Siswa Kelas {{ $kelas->nama_kelas ?? 'Binaan' }}</h3>
                    <p class="text-xs text-gray-500">
                        Status kelengkapan nilai dari <strong>{{ $totalMapel }}</strong> mata pelajaran aktif pada Semester {{ $semesterLabel }} {{ $tahunAjaran }}.
                    </p>
                </div>
                @if($kelas)
                    <a href="{{ route('rapor.index', ['kelas_id' => $kelas->id]) }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-600 hover:bg-brand-700 px-4 py-2 text-xs font-semibold text-white transition shrink-0">
                        <i class="fa-solid fa-file-invoice text-xs"></i>
                        <span>Kelola &amp; Cetak Rapor Kelas</span>
                    </a>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs text-gray-600 dark:text-gray-400">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-800 uppercase text-gray-400">
                            <th class="py-3 text-start font-medium">No</th>
                            <th class="py-3 text-start font-medium">Nama Siswa</th>
                            <th class="py-3 text-start font-medium">NIS / NISN</th>
                            <th class="py-3 text-start font-medium">Kontak Siswa &amp; Ortu</th>
                            <th class="py-3 text-start font-medium">Status Nilai Mapel</th>
                            <th class="py-3 text-end font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($siswas as $idx => $s)
                            <tr>
                                <td class="py-3">{{ $idx + 1 }}</td>
                                <td class="py-3">
                                    <div class="font-semibold text-gray-800 dark:text-white">{{ $s->nama }}</div>
                                    <div class="text-[11px] text-gray-400">{{ $s->jenis_kelamin ?? '-' }}</div>
                                </td>
                                <td class="py-3">
                                    <div>NIS: <strong class="text-gray-700 dark:text-gray-300">{{ $s->nis }}</strong></div>
                                    <div class="text-[11px] text-gray-400">NISN: {{ $s->nisn ?? '-' }}</div>
                                </td>
                                <td class="py-3">
                                    <div>WA: {{ $s->no_wa ?? '-' }}</div>
                                    <div class="text-[11px] text-gray-400">Ortu: {{ $s->wa_ortu ?? '-' }}</div>
                                </td>
                                <td class="py-3">
                                    @if($s->status_nilai === 'lengkap')
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                            Lengkap ({{ $s->nilai_terisi }}/{{ $s->total_mapel }})
                                        </span>
                                    @elseif($s->status_nilai === 'proses')
                                        <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">
                                            Proses ({{ $s->nilai_terisi }}/{{ $s->total_mapel }})
                                        </span>
                                    @elseif($s->status_nilai === 'belum_dinilai')
                                        <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                                            Belum Dinilai (0/{{ $s->total_mapel }})
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                            Belum Ada Mapel
                                        </span>
                                    @endif
                                    @if($s->rata_rata_nilai !== null)
                                        <div class="text-[10px] text-gray-400 mt-0.5">Rata-rata: {{ $s->rata_rata_nilai }}</div>
                                    @endif
                                </td>
                                <td class="py-3 text-end">
                                    @if($kelas)
                                        <a href="{{ route('rapor.print', ['kelas_id' => $kelas->id, 'siswa_id' => $s->id, 'tahun_ajaran' => $tahunAjaran, 'semester' => $rawSemester]) }}"
                                            target="_blank"
                                            class="inline-flex items-center gap-1 rounded-lg bg-gray-100 dark:bg-gray-800 px-3 py-1.5 text-xs font-medium text-gray-700 dark:text-gray-300 hover:bg-brand-50 hover:text-brand-600 dark:hover:bg-brand-500/10 transition">
                                            <i class="fa-solid fa-print text-[10px]"></i>
                                            <span>Rapor Siswa</span>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-gray-500">Belum ada siswa di kelas ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
