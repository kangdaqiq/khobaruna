@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6">
        <!-- Header -->
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Pusat Sinkronisasi Data</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">Kelola sinkronisasi biodata siswa dari Sispendik, nilai ujian CBT, dan rekap absensi semester.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-2 rounded-xl bg-purple-50 dark:bg-purple-500/10 px-3.5 py-2 text-xs font-semibold text-purple-700 dark:text-purple-400">
                    <i class="fa-solid fa-school"></i>
                    <span>Sekolah Aktif: <strong>{{ $currentSchool->name ?? 'Belum Ditentukan' }}</strong></span>
                </span>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800 dark:bg-emerald-500/10 dark:border-emerald-500/20 dark:text-emerald-400 flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                <div><strong>Berhasil!</strong> {{ session('success') }}</div>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800 dark:bg-rose-500/10 dark:border-rose-500/20 dark:text-rose-400 flex items-center gap-2">
                <i class="fa-solid fa-circle-xmark text-rose-600 text-base"></i>
                <div><strong>Gagal:</strong> {{ session('error') }}</div>
            </div>
        @endif

        <!-- Panel 1: Sinkronisasi Biodata Siswa dari Sispendik -->
        <div class="rounded-2xl border border-sky-200 bg-sky-50/40 p-6 shadow-theme-xs dark:border-sky-900/50 dark:bg-sky-950/20 mb-6" x-data="{ isSyncingSispendik: false }">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white flex items-center gap-2">
                        <i class="fa-solid fa-id-card text-sky-600 text-lg"></i>
                        <span>Sinkronisasi Biodata Peserta Didik (Sispendik)</span>
                    </h3>
                    <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                        Memperbarui biodata &amp; NISN siswa yang sudah ada di E-Rapor dari Sispendik berdasarkan <strong>NIS</strong>.
                        Nilai, kelas, dan rekap absensi siswa tidak akan berubah atau hilang.
                    </p>
                </div>
                <form action="{{ route('admin.sync.sispendik') }}" method="POST" @submit="isSyncingSispendik = true" class="shrink-0">
                    @csrf
                    <button type="submit" :disabled="isSyncingSispendik"
                        onclick="return confirm('Perbarui biodata & NISN siswa yang ada di E-Rapor dari Sispendik berdasarkan NIS? Nilai dan absensi tidak akan berubah.')"
                        class="inline-flex items-center gap-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white px-5 py-2.5 text-xs font-bold shadow-theme-sm transition disabled:opacity-50">
                        <i class="fa-solid fa-rotate text-sm" :class="{ 'animate-spin': isSyncingSispendik }"></i>
                        <span x-text="isSyncingSispendik ? 'Menyinkronkan...' : 'Update Biodata dari Sispendik'"></span>
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4 pt-4 border-t border-sky-100 dark:border-sky-900/40">
                <div class="rounded-xl bg-white dark:bg-gray-900 p-3.5 border border-sky-100 dark:border-sky-900/30">
                    <div class="text-[11px] font-semibold text-gray-400 uppercase">Siswa di Sispendik</div>
                    <div class="text-lg font-bold text-gray-800 dark:text-white mt-0.5">
                        {{ number_format($sispendikStatus['total_peserta_didik'] ?? 0) }} Peserta Didik
                    </div>
                </div>
                <div class="rounded-xl bg-white dark:bg-gray-900 p-3.5 border border-sky-100 dark:border-sky-900/30">
                    <div class="text-[11px] font-semibold text-gray-400 uppercase">NISN Terisi di E-Rapor</div>
                    <div class="text-lg font-bold text-sky-600 dark:text-sky-400 mt-0.5">
                        {{ number_format($localCounts['siswas_with_nisn'] ?? 0) }} / {{ number_format($localCounts['siswas'] ?? 0) }} Siswa
                    </div>
                </div>
                <div class="rounded-xl bg-white dark:bg-gray-900 p-3.5 border border-sky-100 dark:border-sky-900/30">
                    <div class="text-[11px] font-semibold text-gray-400 uppercase">Status Integrasi</div>
                    @if(!empty($sispendikStatus['connected']))
                        <div class="text-xs font-bold text-emerald-600 dark:text-emerald-400 mt-1 flex items-center gap-1.5">
                            <i class="fa-solid fa-check-circle"></i> Terhubung &amp; Siap
                        </div>
                    @else
                        <div class="text-xs font-bold text-rose-600 dark:text-rose-400 mt-1 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-xmark"></i> Tidak Terhubung
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Panel 2: Sinkronisasi Nilai CBT Exam Web -->
        <div class="rounded-2xl border border-purple-200 bg-purple-50/40 p-6 shadow-theme-xs dark:border-purple-900/50 dark:bg-purple-950/20 mb-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white flex items-center gap-2">
                        <i class="fa-solid fa-laptop-file text-purple-600 text-lg"></i>
                        <span>Sinkronisasi Nilai CBT Exam Web (Ujian Akhir Semester / SAS)</span>
                    </h3>
                    <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                        Tarik nilai siswa yang telah menyelesaikan ujian SAS dari CBT. Nilai otomatis masuk ke kolom nilai SAS dan mengkalkulasi Nilai Akhir Rapor.
                    </p>
                </div>
                <form action="{{ route('admin.sync.exam') }}" method="POST" class="shrink-0">
                    @csrf
                    <input type="hidden" name="school_id" value="{{ $currentSchool->id ?? '' }}">
                    <button type="submit"
                        onclick="return confirm('Tarik seluruh nilai ujian SAS dari Exam Web ke E-Rapor?')"
                        class="inline-flex items-center gap-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white px-5 py-2.5 text-xs font-bold shadow-theme-sm transition">
                        <i class="fa-solid fa-cloud-arrow-down text-sm"></i>
                        <span>Tarik Nilai SAS Massal</span>
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4 pt-4 border-t border-purple-100 dark:border-purple-900/40">
                <div class="rounded-xl bg-white dark:bg-gray-900 p-3.5 border border-purple-100 dark:border-purple-900/30">
                    <div class="text-[11px] font-semibold text-gray-400 uppercase">Ujian SAS Terdeteksi</div>
                    <div class="text-lg font-bold text-gray-800 dark:text-white mt-0.5">
                        {{ $examSummary['total_ujian'] ?? 0 }} Pelaksanaan
                    </div>
                </div>
                <div class="rounded-xl bg-white dark:bg-gray-900 p-3.5 border border-purple-100 dark:border-purple-900/30">
                    <div class="text-[11px] font-semibold text-gray-400 uppercase">Siswa Selesai Ujian</div>
                    <div class="text-lg font-bold text-purple-600 dark:text-purple-400 mt-0.5">
                        {{ $examSummary['total_peserta_selesai'] ?? 0 }} Nilai Siap Ditarik
                    </div>
                </div>
                <div class="rounded-xl bg-white dark:bg-gray-900 p-3.5 border border-purple-100 dark:border-purple-900/30">
                    <div class="text-[11px] font-semibold text-gray-400 uppercase">Status Integrasi</div>
                    @if(!empty($examSummary['connected']))
                        <div class="text-xs font-bold text-emerald-600 dark:text-emerald-400 mt-1 flex items-center gap-1.5">
                            <i class="fa-solid fa-check-circle"></i> Terhubung &amp; Siap
                        </div>
                    @else
                        <div class="text-xs font-bold text-rose-600 dark:text-rose-400 mt-1 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-xmark"></i> Tidak Terhubung
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Panel 3: Sinkronisasi Rekap Absensi Semester -->
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-6 shadow-theme-xs dark:border-emerald-900/50 dark:bg-emerald-950/20 mb-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white flex items-center gap-2">
                        <i class="fa-solid fa-calendar-check text-emerald-600 text-lg"></i>
                        <span>Sinkronisasi Rekap Absensi 1 Semester</span>
                    </h3>
                    <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                        Tentukan rentang tanggal 1 semester (mulai tgl s/d selesai) untuk menarik rekapitulasi kehadiran siswa (Total Masuk, Sakit, Izin, Alpha, dan Bolos).
                    </p>
                </div>
                <div class="flex items-center gap-2.5 shrink-0">
                    <a href="{{ route('admin.absensi.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 text-xs font-bold shadow-theme-sm transition">
                        <i class="fa-solid fa-calendar-days text-sm"></i>
                        <span>Buka Rekap Absensi Semester</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Sync History Logs -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
            <h3 class="text-base font-semibold text-gray-800 dark:text-white mb-4">Riwayat Log Sinkronisasi</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs text-gray-600 dark:text-gray-400">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-800 uppercase text-gray-400 font-medium">
                            <th class="py-3 px-4 text-start">Waktu</th>
                            <th class="py-3 px-4 text-start">Jalur Sumber</th>
                            <th class="py-3 px-4 text-start">Pesan Hasil</th>
                            <th class="py-3 px-4 text-end">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($logs as $l)
                            <tr>
                                <td class="py-3 px-4 font-mono">{{ $l->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="py-3 px-4 font-medium text-gray-800 dark:text-gray-200">{{ $l->source_url ?? 'Auto' }}</td>
                                <td class="py-3 px-4">{{ $l->message }}</td>
                                <td class="py-3 px-4 text-end">
                                    @if($l->status === 'success')
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-600 dark:bg-emerald-500/10">Sukses</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-600 dark:bg-rose-500/10">Gagal</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-gray-500">Belum ada riwayat sinkronisasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
