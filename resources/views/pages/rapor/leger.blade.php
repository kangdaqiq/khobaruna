@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ search: '' }">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white tracking-tight">Leger Nilai Kelas</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                Rekapitulasi matriks nilai akhir seluruh mata pelajaran, peringkat kelas, dan ketidakhadiran siswa.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('rapor.index', ['kelas_id' => $selectedKelas?->id, 'tahun_ajaran' => $currentTahunAjaran, 'semester' => $currentSemester]) }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <svg class="w-4 h-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Cetak Rapor
            </a>

            @if($selectedKelas)
                <a href="{{ route('rapor.leger.export', ['kelas_id' => $selectedKelas->id, 'tahun_ajaran' => $currentTahunAjaran, 'semester' => $currentSemester]) }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-success-300 dark:border-success-500/40 bg-success-50 dark:bg-success-500/10 text-xs font-semibold text-success-700 dark:text-success-400 hover:bg-success-100 dark:hover:bg-success-500/20 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    Export Excel (.xls)
                </a>

                <a href="{{ route('rapor.leger.print', ['kelas_id' => $selectedKelas->id, 'tahun_ajaran' => $currentTahunAjaran, 'semester' => $currentSemester]) }}"
                   target="_blank"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-xs font-semibold text-white shadow-theme-xs transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
                    </svg>
                    Cetak Leger (PDF)
                </a>
            @endif
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4 sm:p-5 shadow-theme-xs">
        <form method="GET" action="{{ route('rapor.leger') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
            <div>
                <label for="kelas_id" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">
                    Kelas / Rombel
                </label>
                <select name="kelas_id" id="kelas_id" onchange="this.form.submit()"
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-3.5 py-2.5 text-sm text-gray-800 dark:text-white focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 outline-none">
                    @forelse($kelasList as $kelas)
                        <option value="{{ $kelas->id }}" {{ $selectedKelas && $selectedKelas->id === $kelas->id ? 'selected' : '' }}>
                            {{ $kelas->nama_kelas }} (Tingkat {{ $kelas->tingkat }})
                        </option>
                    @empty
                        <option value="">Tidak ada kelas tersedia</option>
                    @endforelse
                </select>
            </div>

            <div>
                <label for="tahun_ajaran" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">
                    Tahun Ajaran
                </label>
                <select name="tahun_ajaran" id="tahun_ajaran" onchange="this.form.submit()"
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-3.5 py-2.5 text-sm text-gray-800 dark:text-white focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 outline-none">
                    @foreach($tahunAjaranOptions as $ta)
                        <option value="{{ $ta }}" {{ $currentTahunAjaran === $ta ? 'selected' : '' }}>{{ $ta }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="semester" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">
                    Semester
                </label>
                <select name="semester" id="semester" onchange="this.form.submit()"
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-3.5 py-2.5 text-sm text-gray-800 dark:text-white focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 outline-none">
                    <option value="1" {{ (string) $currentSemester === '1' ? 'selected' : '' }}>Semester 1 (Ganjil)</option>
                    <option value="2" {{ (string) $currentSemester === '2' ? 'selected' : '' }}>Semester 2 (Genap)</option>
                </select>
            </div>

            <div>
                <label for="student-search" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">
                    Cari Siswa (Filter Cepat)
                </label>
                <div class="relative">
                    <input id="student-search" type="text" x-model="search" placeholder="Nama / NIS siswa..."
                           class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 ps-9 pe-3.5 py-2.5 text-sm text-gray-800 dark:text-white placeholder:text-gray-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 outline-none">
                    <svg class="w-4 h-4 text-gray-400 absolute start-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                </div>
            </div>
        </form>
    </div>

    @if(!$selectedKelas || !$leger)
        <div class="rounded-2xl border border-dashed border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 p-10 text-center">
            <p class="text-base font-semibold text-gray-700 dark:text-gray-200">Belum ada kelas yang dapat ditampilkan</p>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                Pastikan data rombel/kelas sudah tersedia atau Anda terdaftar sebagai wali kelas.
            </p>
        </div>
    @else
        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4 shadow-theme-xs">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Kelas & Wali Kelas</p>
                <p class="text-lg font-bold text-gray-800 dark:text-white mt-1">{{ $selectedKelas->nama_kelas }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">
                    {{ $leger['waliKelas']->nama ?? ($selectedKelas->wali_kelas_nama ?: 'Belum ditetapkan') }}
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4 shadow-theme-xs">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Siswa & Mapel</p>
                <p class="text-lg font-bold text-gray-800 dark:text-white mt-1">
                    {{ $leger['summary']['total_siswa'] }} Siswa · {{ $leger['summary']['total_mapel'] }} Mapel
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">KKM Acuan Kelas: {{ number_format($leger['summary']['kkm'], 0) }}</p>
            </div>

            <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4 shadow-theme-xs">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Rata-rata Kelas</p>
                <p class="text-lg font-bold text-brand-600 dark:text-brand-400 mt-1">
                    {{ $leger['summary']['class_avg'] !== null ? number_format($leger['summary']['class_avg'], 2) : '-' }}
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Semester {{ $leger['semesterLabel'] }} · {{ $leger['tahunAjaran'] }}
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4 shadow-theme-xs">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Rentang Rata-rata Siswa</p>
                <p class="text-lg font-bold text-gray-800 dark:text-white mt-1">
                    @if($leger['summary']['highest_avg'] !== null)
                        {{ number_format($leger['summary']['lowest_avg'], 2) }} – {{ number_format($leger['summary']['highest_avg'], 2) }}
                    @else
                        -
                    @endif
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Terendah s/d Tertinggi</p>
            </div>
        </div>

        {{-- Leger Matrix Card --}}
        <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 shadow-theme-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-gray-800 dark:text-white">
                        Matriks Leger Nilai — {{ $selectedKelas->nama_kelas }}
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Nilai bertanda merah menandakan di bawah KKM ({{ number_format($leger['summary']['kkm'], 0) }}). Geser tabel ke samping untuk melihat seluruh mata pelajaran.
                    </p>
                </div>
                <div class="flex items-center gap-3 text-xs">
                    <span class="inline-flex items-center gap-1.5 text-error-600 dark:text-error-400 font-medium">
                        <span class="w-2.5 h-2.5 rounded-full bg-error-500"></span>
                        Di bawah KKM
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-success-600 dark:text-success-400 font-medium">
                        <span class="w-2.5 h-2.5 rounded-full bg-success-500"></span>
                        Peringkat 1–3
                    </span>
                </div>
            </div>

            @if($leger['rows']->isEmpty())
                <div class="p-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    Belum ada peserta didik aktif pada kelas {{ $selectedKelas->nama_kelas }}.
                </div>
            @elseif($leger['mapels']->isEmpty())
                <div class="p-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    Belum ada mata pelajaran atau nilai yang tercatat untuk kelas {{ $selectedKelas->nama_kelas }}.
                </div>
            @else
                <div class="overflow-x-auto custom-scrollbar">
                    <table class="w-full text-xs border-collapse">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-800/80 border-b border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200">
                                <th rowspan="2" class="sticky start-0 z-20 bg-gray-50 dark:bg-gray-800 px-3 py-3 text-center font-semibold border-e border-gray-200 dark:border-gray-700 w-10">
                                    No
                                </th>
                                <th rowspan="2" class="sticky start-10 z-20 bg-gray-50 dark:bg-gray-800 px-3.5 py-3 text-start font-semibold border-e border-gray-200 dark:border-gray-700 min-w-[200px] shadow-[2px_0_4px_-2px_rgba(0,0,0,0.08)]">
                                    Peserta Didik
                                </th>
                                <th colspan="{{ $leger['mapels']->count() }}" class="px-3 py-2 text-center font-bold border-b border-e border-gray-200 dark:border-gray-700 uppercase tracking-wider text-[11px] text-gray-600 dark:text-gray-300">
                                    Nilai Akhir Mata Pelajaran
                                </th>
                                <th rowspan="2" class="px-3 py-3 text-center font-semibold border-e border-gray-200 dark:border-gray-700 bg-brand-50/60 dark:bg-brand-500/10 min-w-[68px]">
                                    Jumlah
                                </th>
                                <th rowspan="2" class="px-3 py-3 text-center font-semibold border-e border-gray-200 dark:border-gray-700 bg-brand-50/60 dark:bg-brand-500/10 min-w-[70px]">
                                    Rata²
                                </th>
                                <th rowspan="2" class="px-3 py-3 text-center font-semibold border-e border-gray-200 dark:border-gray-700 bg-success-50/60 dark:bg-success-500/10 min-w-[58px]">
                                    Rank
                                </th>
                                <th colspan="3" class="px-2 py-2 text-center font-semibold border-b border-e border-gray-200 dark:border-gray-700">
                                    Kehadiran
                                </th>
                                @if($leger['isGenap'])
                                    <th rowspan="2" class="px-3 py-3 text-center font-semibold min-w-[110px]">
                                        Keterangan
                                    </th>
                                @endif
                            </tr>
                            <tr class="bg-gray-50 dark:bg-gray-800/80 border-b border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300">
                                @foreach($leger['mapels'] as $mapel)
                                    <th class="px-2.5 py-2 text-center font-semibold border-e border-gray-200 dark:border-gray-700 min-w-[78px] max-w-[110px]"
                                        title="{{ $mapel->nama_mapel }}">
                                        <span class="block leading-tight line-clamp-2">{{ $mapel->kode_mapel ?: $mapel->nama_mapel }}</span>
                                        @if($mapel->kode_mapel)
                                            <span class="block text-[10px] font-normal text-gray-400 dark:text-gray-500 truncate mt-0.5">{{ $mapel->nama_mapel }}</span>
                                        @endif
                                    </th>
                                @endforeach
                                <th class="px-2 py-2 text-center font-semibold border-e border-gray-200 dark:border-gray-700 w-9" title="Sakit">S</th>
                                <th class="px-2 py-2 text-center font-semibold border-e border-gray-200 dark:border-gray-700 w-9" title="Izin">I</th>
                                <th class="px-2 py-2 text-center font-semibold border-e border-gray-200 dark:border-gray-700 w-9" title="Tanpa Keterangan">A</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach($leger['rows'] as $idx => $row)
                                @php
                                    $searchKey = strtolower(($row->siswa->nama ?? '') . ' ' . ($row->siswa->nis ?? '') . ' ' . ($row->siswa->nisn ?? ''));
                                    $isTop3 = $row->peringkat !== null && $row->peringkat <= 3;
                                @endphp
                                <tr x-show="search === '' || @js($searchKey).includes(search.toLowerCase())"
                                    class="hover:bg-gray-50/90 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="sticky start-0 z-10 bg-white dark:bg-gray-900 px-3 py-2.5 text-center text-gray-500 dark:text-gray-400 border-e border-gray-200 dark:border-gray-800 font-medium">
                                        {{ $idx + 1 }}
                                    </td>
                                    <td class="sticky start-10 z-10 bg-white dark:bg-gray-900 px-3.5 py-2.5 border-e border-gray-200 dark:border-gray-800 shadow-[2px_0_4px_-2px_rgba(0,0,0,0.06)]">
                                        <div class="font-semibold text-gray-800 dark:text-white leading-snug">{{ $row->siswa->nama }}</div>
                                        <div class="text-[11px] text-gray-400 dark:text-gray-500">
                                            NIS: {{ $row->siswa->nis ?? '-' }} · {{ $row->siswa->jenis_kelamin === 'P' ? 'P' : 'L' }}
                                        </div>
                                    </td>

                                    @foreach($leger['mapels'] as $mapel)
                                        @php
                                            $cell = $row->scores[$mapel->id] ?? null;
                                            $nilai = $cell['nilai_akhir'] ?? null;
                                            $belowKkm = $cell['is_below_kkm'] ?? false;
                                        @endphp
                                        <td class="px-2.5 py-2.5 text-center border-e border-gray-200 dark:border-gray-800 tabular-nums {{ $belowKkm ? 'bg-error-50/70 dark:bg-error-500/10 text-error-600 dark:text-error-400 font-bold' : 'text-gray-700 dark:text-gray-200 font-medium' }}">
                                            {{ $nilai !== null ? number_format($nilai, 0) : '-' }}
                                        </td>
                                    @endforeach

                                    <td class="px-3 py-2.5 text-center font-bold text-gray-800 dark:text-white border-e border-gray-200 dark:border-gray-800 bg-brand-50/30 dark:bg-brand-500/5 tabular-nums">
                                        {{ $row->mapel_terisi > 0 ? number_format($row->jumlah_nilai, 0) : '-' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-bold text-brand-700 dark:text-brand-300 border-e border-gray-200 dark:border-gray-800 bg-brand-50/30 dark:bg-brand-500/5 tabular-nums">
                                        {{ $row->rata_rata !== null ? number_format($row->rata_rata, 2) : '-' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center border-e border-gray-200 dark:border-gray-800 bg-success-50/20 dark:bg-success-500/5">
                                        @if($row->peringkat !== null)
                                            <span class="inline-flex items-center justify-center min-w-[24px] px-1.5 py-0.5 rounded-full text-[11px] font-bold {{ $isTop3 ? 'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-300' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
                                                {{ $row->peringkat }}
                                            </span>
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>

                                    <td class="px-2 py-2.5 text-center border-e border-gray-200 dark:border-gray-800 tabular-nums text-gray-600 dark:text-gray-300">{{ $row->sakit }}</td>
                                    <td class="px-2 py-2.5 text-center border-e border-gray-200 dark:border-gray-800 tabular-nums text-gray-600 dark:text-gray-300">{{ $row->izin }}</td>
                                    <td class="px-2 py-2.5 text-center border-e border-gray-200 dark:border-gray-800 tabular-nums {{ $row->alpha > 0 ? 'text-error-600 dark:text-error-400 font-semibold' : 'text-gray-600 dark:text-gray-300' }}">{{ $row->alpha }}</td>

                                    @if($leger['isGenap'])
                                        <td class="px-3 py-2.5 text-center text-[11px] font-medium text-gray-700 dark:text-gray-300">
                                            {{ $row->kenaikan_kelas ?? '-' }}
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>

                        <tfoot class="border-t-2 border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/90 text-gray-700 dark:text-gray-200 font-semibold">
                            @php
                                $trailingCols = 6 + ($leger['isGenap'] ? 1 : 0);
                            @endphp
                            <tr>
                                <td colspan="2" class="sticky start-0 z-10 bg-gray-50 dark:bg-gray-800 px-3.5 py-2 text-start border-e border-gray-200 dark:border-gray-700">
                                    Jumlah Nilai Mapel
                                </td>
                                @foreach($leger['mapels'] as $mapel)
                                    @php $stat = $leger['mapelStats'][$mapel->id] ?? null; @endphp
                                    <td class="px-2.5 py-2 text-center border-e border-gray-200 dark:border-gray-700 tabular-nums">
                                        {{ ($stat && $stat['filled_count'] > 0) ? number_format($stat['sum'], 0) : '-' }}
                                    </td>
                                @endforeach
                                <td colspan="{{ $trailingCols }}" class="px-3 py-2 text-center text-gray-400 dark:text-gray-500 font-normal"></td>
                            </tr>
                            <tr>
                                <td colspan="2" class="sticky start-0 z-10 bg-gray-50 dark:bg-gray-800 px-3.5 py-2 text-start border-e border-gray-200 dark:border-gray-700">
                                    Rata-rata Mapel
                                </td>
                                @foreach($leger['mapels'] as $mapel)
                                    @php $stat = $leger['mapelStats'][$mapel->id] ?? null; @endphp
                                    <td class="px-2.5 py-2 text-center border-e border-gray-200 dark:border-gray-700 tabular-nums text-brand-600 dark:text-brand-400">
                                        {{ ($stat && $stat['avg'] !== null) ? number_format($stat['avg'], 2) : '-' }}
                                    </td>
                                @endforeach
                                <td class="px-3 py-2 text-center border-e border-gray-200 dark:border-gray-700">-</td>
                                <td class="px-3 py-2 text-center border-e border-gray-200 dark:border-gray-700 font-bold text-brand-600 dark:text-brand-400 tabular-nums">
                                    {{ $leger['summary']['class_avg'] !== null ? number_format($leger['summary']['class_avg'], 2) : '-' }}
                                </td>
                                <td colspan="{{ $trailingCols - 2 }}"></td>
                            </tr>
                            <tr>
                                <td colspan="2" class="sticky start-0 z-10 bg-gray-50 dark:bg-gray-800 px-3.5 py-2 text-start border-e border-gray-200 dark:border-gray-700">
                                    Nilai Tertinggi
                                </td>
                                @foreach($leger['mapels'] as $mapel)
                                    @php $stat = $leger['mapelStats'][$mapel->id] ?? null; @endphp
                                    <td class="px-2.5 py-2 text-center border-e border-gray-200 dark:border-gray-700 tabular-nums text-success-600 dark:text-success-400">
                                        {{ ($stat && $stat['max'] !== null) ? number_format($stat['max'], 0) : '-' }}
                                    </td>
                                @endforeach
                                <td colspan="{{ $trailingCols }}"></td>
                            </tr>
                            <tr>
                                <td colspan="2" class="sticky start-0 z-10 bg-gray-50 dark:bg-gray-800 px-3.5 py-2 text-start border-e border-gray-200 dark:border-gray-700">
                                    Nilai Terendah
                                </td>
                                @foreach($leger['mapels'] as $mapel)
                                    @php $stat = $leger['mapelStats'][$mapel->id] ?? null; @endphp
                                    <td class="px-2.5 py-2 text-center border-e border-gray-200 dark:border-gray-700 tabular-nums text-error-600 dark:text-error-400">
                                        {{ ($stat && $stat['min'] !== null) ? number_format($stat['min'], 0) : '-' }}
                                    </td>
                                @endforeach
                                <td colspan="{{ $trailingCols }}"></td>
                            </tr>
                            <tr>
                                <td colspan="2" class="sticky start-0 z-10 bg-gray-50 dark:bg-gray-800 px-3.5 py-2 text-start border-e border-gray-200 dark:border-gray-700">
                                    Siswa Tuntas (&ge; KKM {{ number_format($leger['summary']['kkm'], 0) }})
                                </td>
                                @foreach($leger['mapels'] as $mapel)
                                    @php $stat = $leger['mapelStats'][$mapel->id] ?? null; @endphp
                                    <td class="px-2.5 py-2 text-center border-e border-gray-200 dark:border-gray-700 tabular-nums">
                                        {{ ($stat && $stat['filled_count'] > 0) ? ($stat['tuntas_count'] . '/' . $stat['filled_count']) : '-' }}
                                    </td>
                                @endforeach
                                <td colspan="{{ $trailingCols }}"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
