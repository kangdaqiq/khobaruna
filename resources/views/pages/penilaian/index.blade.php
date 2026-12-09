@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Breadcrumb & Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-common.page-breadcrumb :pageTitle="'Penilaian Mata Pelajaran'" />

        @if($isGuru && $guru)
            <div class="rounded-xl border border-brand-200 bg-brand-50/60 dark:border-brand-500/20 dark:bg-brand-500/10 px-3.5 py-2 text-xs text-brand-800 dark:text-brand-300 flex items-center gap-2">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                <span>Guru: <strong>{{ $guru->nama }}</strong> (NIP: {{ $guru->nip ?? '-' }})</span>
            </div>
        @endif
    </div>

    @if(!empty($isWaka))
        <!-- Toggle Mode untuk Waka Kurikulum yang juga Mengajar -->
        <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 dark:border-gray-800 pb-3">
            <a href="{{ route('penilaian.index') }}"
                class="px-4 py-2 text-xs font-semibold rounded-xl transition inline-flex items-center gap-2 {{ empty($mode) ? 'bg-indigo-600 text-white shadow-theme-xs' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300' }}">
                <i class="fa-solid fa-list-check text-xs"></i>
                <span>Supervisi Semua Rombel (Waka Kurikulum)</span>
            </a>
            <a href="{{ route('penilaian.index', ['mode' => 'mengajar']) }}"
                class="px-4 py-2 text-xs font-semibold rounded-xl transition inline-flex items-center gap-2 {{ $mode === 'mengajar' ? 'bg-brand-500 text-white shadow-theme-xs' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300' }}">
                <i class="fa-solid fa-chalkboard-user text-xs"></i>
                <span>Kelas Yang Saya Ajar (Guru Mapel)</span>
            </a>
        </div>
    @endif

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 text-xs font-medium text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300 flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-4 text-xs font-medium text-rose-800 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300 flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if(!empty($isAdmin))
        <!-- Pengaturan Bobot Nilai Akhir Global (Khusus Admin) -->
        <div x-data="{
            h: {{ $bobotHarian ?? 50 }},
            sts: {{ $bobotSts ?? 20 }},
            sas: {{ $bobotSas ?? 30 }},
            get total() { return (Number(this.h) || 0) + (Number(this.sts) || 0) + (Number(this.sas) || 0); }
        }" class="rounded-2xl border border-purple-200 bg-white p-5 shadow-theme-xs dark:border-purple-900/40 dark:bg-gray-900">
            <form method="POST" action="{{ route('penilaian.bobot.update') }}" class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                @csrf
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200 flex items-center gap-2">
                        <i class="fa-solid fa-sliders text-purple-500"></i>
                        <span>Pengaturan Bobot Nilai Akhir Global (Khusus Admin)</span>
                    </h3>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">
                        Setiap kali bobot diperbarui, seluruh nilai akhir siswa yang sudah diinput akan otomatis dihitung ulang.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs text-gray-600 dark:text-gray-300 font-medium">Harian:</span>
                        <div class="relative w-16">
                            <input type="number" min="0" max="100" name="bobot_harian" x-model.number="h" required
                                class="w-full text-center rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 py-1.5 pe-4 text-xs font-bold font-mono text-gray-800 dark:text-white focus:border-brand-500 focus:outline-hidden">
                            <span class="absolute end-1.5 top-2 text-[10px] text-gray-400">%</span>
                        </div>
                    </div>
                    <span class="text-gray-400 font-bold">:</span>
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs text-amber-600 dark:text-amber-400 font-medium">STS:</span>
                        <div class="relative w-16">
                            <input type="number" min="0" max="100" name="bobot_sts" x-model.number="sts" required
                                class="w-full text-center rounded-lg border border-amber-200 dark:border-amber-800/60 bg-amber-50/50 dark:bg-amber-900/20 py-1.5 pe-4 text-xs font-bold font-mono text-amber-800 dark:text-amber-300 focus:border-amber-500 focus:outline-hidden">
                            <span class="absolute end-1.5 top-2 text-[10px] text-gray-400">%</span>
                        </div>
                    </div>
                    <span class="text-gray-400 font-bold">:</span>
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs text-purple-600 dark:text-purple-400 font-medium">SAS:</span>
                        <div class="relative w-16">
                            <input type="number" min="0" max="100" name="bobot_sas" x-model.number="sas" required
                                class="w-full text-center rounded-lg border border-purple-200 dark:border-purple-800/60 bg-purple-50/50 dark:bg-purple-900/20 py-1.5 pe-4 text-xs font-bold font-mono text-purple-800 dark:text-purple-300 focus:border-purple-500 focus:outline-hidden">
                            <span class="absolute end-1.5 top-2 text-[10px] text-gray-400">%</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-1">
                        <button type="button" @click="h=50; sts=20; sas=30" class="rounded-md border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-2 py-1 text-[11px] font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100">50:20:30</button>
                        <button type="button" @click="h=40; sts=30; sas=30" class="rounded-md border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-2 py-1 text-[11px] font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100">40:30:30</button>
                        <button type="button" @click="h=60; sts=0; sas=40" class="rounded-md border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-2 py-1 text-[11px] font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100">60:0:40</button>
                    </div>

                    <span class="text-[11px] font-mono font-semibold px-2 py-1 rounded-lg"
                        :class="total === 100 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400'">
                        Total: <span x-text="total"></span>%
                    </span>

                    <button type="submit" :disabled="total <= 0"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-purple-600 px-4 py-2 text-xs font-bold text-white shadow-theme-xs hover:bg-purple-700 transition disabled:opacity-50">
                        <i class="fa-solid fa-arrows-rotate"></i>
                        <span>Simpan &amp; Hitung Ulang</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Panel Kunci Nilai Massal (Khusus Admin) -->
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                    <i class="fa-solid fa-lock text-sm"></i>
                </div>
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200">
                        Kontrol Kunci Nilai Peninjauan (Admin)
                    </h3>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                        Saat ini <strong class="text-rose-600 dark:text-rose-400">{{ $lockedCount ?? 0 }}</strong> dari {{ $assignments->count() }} mapel terkunci. Mapel yang dikunci tidak dapat diubah oleh guru hingga kunci dibuka Admin.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <form method="POST" action="{{ route('penilaian.lock-completed') }}" onsubmit="return confirm('Kunci semua mapel yang progresnya sudah 100%?')">
                    @csrf
                    <button type="submit" @disabled(($readyToLockCount ?? 0) === 0)
                        class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-3.5 py-2 text-xs font-semibold text-white shadow-theme-xs hover:bg-rose-700 transition disabled:opacity-45 disabled:cursor-not-allowed">
                        <i class="fa-solid fa-lock"></i>
                        <span>Kunci Semua 100% ({{ $readyToLockCount ?? 0 }})</span>
                    </button>
                </form>

                @if(($lockedCount ?? 0) > 0)
                    <form method="POST" action="{{ route('penilaian.unlock-all') }}" onsubmit="return confirm('Buka semua kunci nilai mapel agar guru dapat mengedit kembali?')">
                        @csrf
                        <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50 dark:bg-emerald-500/10 px-3.5 py-2 text-xs font-semibold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-500/20 transition">
                            <i class="fa-solid fa-lock-open"></i>
                            <span>Buka Semua Kunci ({{ $lockedCount }})</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    @if(!empty($error))
        <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-4 text-xs font-medium text-rose-800 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300 flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
            <span>{{ $error }}</span>
        </div>
    @endif

    <!-- Alert Informasi Hak Akses Penilaian -->
    <div class="rounded-2xl border border-blue-200 bg-blue-50/60 p-4.5 dark:border-blue-500/20 dark:bg-blue-500/10">
        <div class="flex items-start gap-3">
            <span class="text-xl text-blue-600 dark:text-blue-400">
                <i class="fa-solid fa-shield-halved"></i>
            </span>
            <div>
                <h4 class="text-xs font-bold text-blue-900 dark:text-blue-300">Sistem Otorisasi Penilaian Mandiri</h4>
                <p class="text-xs text-blue-700 dark:text-blue-400 mt-0.5">
                    Sesuai kebijakan akademik, guru hanya dapat mengisi dan mengubah nilai untuk <strong>kelas dan mata pelajaran yang tercatat resmi di SK Pembagian Tugas Mengajar</strong>. Rombel atau mapel di luar penugasan Anda akan diproteksi otomatis.
                </p>
            </div>
        </div>
    </div>

    <!-- Filter Penilaian & Status Kunci -->
    @php
        $hasActiveFilter = request()->filled('guru_id') || request()->filled('mapel_id') || request()->filled('kelas_id') || request()->filled('lock_status') || request()->filled('progress_status');
        $resetUrl = $mode === 'mengajar' ? route('penilaian.index', ['mode' => 'mengajar']) : route('penilaian.index');
    @endphp
    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
        <form method="GET" action="{{ route('penilaian.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            @if($mode === 'mengajar')
                <input type="hidden" name="mode" value="mengajar">
            @endif

            @if(!$isGuru)
                <div>
                    <select name="guru_id" class="w-full rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50 px-3 py-2 text-xs text-gray-800 dark:text-white focus:border-brand-500 focus:outline-hidden">
                        <option value="">Semua Guru</option>
                        @foreach($gurus as $g)
                            <option value="{{ $g->id }}" {{ request('guru_id') == $g->id ? 'selected' : '' }}>{{ $g->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <select name="mapel_id" class="w-full rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50 px-3 py-2 text-xs text-gray-800 dark:text-white focus:border-brand-500 focus:outline-hidden">
                        <option value="">Semua Mapel</option>
                        @foreach($mapels as $m)
                            <option value="{{ $m->id }}" {{ request('mapel_id') == $m->id ? 'selected' : '' }}>{{ $m->nama_mapel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <select name="kelas_id" class="w-full rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50 px-3 py-2 text-xs text-gray-800 dark:text-white focus:border-brand-500 focus:outline-hidden">
                        <option value="">Semua Kelas</option>
                        @foreach($kelases as $k)
                            <option value="{{ $k->id }}" {{ request('kelas_id') == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <select name="lock_status" class="w-full rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50 px-3 py-2 text-xs text-gray-800 dark:text-white focus:border-brand-500 focus:outline-hidden">
                    <option value="">Semua Status Kunci</option>
                    <option value="locked" {{ ($lockStatus ?? '') === 'locked' ? 'selected' : '' }}>Terkunci</option>
                    <option value="unlocked" {{ ($lockStatus ?? '') === 'unlocked' ? 'selected' : '' }}>Terbuka (Belum Dikunci)</option>
                </select>
            </div>

            <div>
                <select name="progress_status" class="w-full rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50 px-3 py-2 text-xs text-gray-800 dark:text-white focus:border-brand-500 focus:outline-hidden">
                    <option value="">Semua Progres</option>
                    <option value="complete" {{ ($progressStatus ?? '') === 'complete' ? 'selected' : '' }}>Lengkap (100%)</option>
                    <option value="incomplete" {{ ($progressStatus ?? '') === 'incomplete' ? 'selected' : '' }}>Belum Lengkap (&lt;100%)</option>
                    <option value="empty" {{ ($progressStatus ?? '') === 'empty' ? 'selected' : '' }}>Belum Diisi (0%)</option>
                </select>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="flex-1 rounded-lg bg-brand-500 hover:bg-brand-600 text-white text-xs font-semibold py-2 px-3 transition">
                    Terapkan Filter
                </button>
                @if($hasActiveFilter)
                    <a href="{{ $resetUrl }}" class="rounded-lg border border-gray-200 dark:border-gray-700 px-3 py-2 text-xs text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800 flex items-center transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Daftar Penugasan & Progres Penilaian -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 dark:border-gray-800 px-5 py-3.5 bg-gray-50/60 dark:bg-gray-800/30">
            <div class="text-xs font-semibold text-gray-700 dark:text-gray-200">
                Daftar Penilaian Mapel &amp; Rombel
                <span class="ms-1.5 rounded-full bg-gray-200/80 dark:bg-gray-700 px-2 py-0.5 text-[11px] font-bold text-gray-700 dark:text-gray-200">
                    {{ $assignments->count() }} Data
                </span>
            </div>
            <div class="text-[11px] text-gray-500 dark:text-gray-400">
                Urutan: Progres tertinggi &bull; Terkunci lebih dulu
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-gray-600 dark:text-gray-400">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-800/40 text-[11px] uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400">
                        <th class="py-3 px-3 text-center w-12">No</th>
                        <th class="py-3 px-4 text-start w-36">Kelas</th>
                        <th class="py-3 px-4 text-start min-w-[200px]">Mata Pelajaran</th>
                        @if(!$isGuru)
                            <th class="py-3 px-4 text-start min-w-[180px]">Guru Pengampu</th>
                        @endif
                        <th class="py-3 px-4 text-start min-w-[280px]">Progres Penilaian</th>
                        <th class="py-3 px-4 text-center w-32">Status Kunci</th>
                        <th class="py-3 px-4 text-end min-w-[220px]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($assignments as $idx => $assign)
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/30 transition">
                            <td class="py-3.5 px-3 text-center font-medium text-gray-400">
                                {{ $idx + 1 }}
                            </td>
                            <td class="py-3.5 px-4 align-top">
                                <span class="inline-block rounded-lg bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400 px-2.5 py-1 font-bold text-xs">
                                    {{ $assign->kelas?->nama_kelas ?? 'Kelas -' }}
                                </span>
                                <div class="mt-1 text-[11px] text-gray-400">
                                    {{ $assign->mapel?->kelompok ?? 'Umum' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4 align-top">
                                <div class="font-bold text-gray-800 dark:text-white text-sm">
                                    {{ $assign->mapel?->nama_mapel ?? 'Mata Pelajaran' }}
                                </div>
                                <div class="text-[11px] text-gray-400 mt-0.5">
                                    Kode: {{ $assign->mapel?->kode_mapel ?? '-' }}
                                </div>
                            </td>
                            @if(!$isGuru)
                                <td class="py-3.5 px-4 align-top">
                                    <div class="inline-flex items-center gap-1.5 font-medium text-gray-800 dark:text-gray-200">
                                        <i class="fa-solid fa-chalkboard-user text-brand-500 text-[11px]"></i>
                                        <span>{{ $assign->guru?->nama ?? '-' }}</span>
                                    </div>
                                </td>
                            @endif
                            <td class="py-3.5 px-4 align-top">
                                <div class="space-y-1.5 max-w-sm">
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="font-semibold {{ $assign->progress === 100 ? 'text-emerald-600 dark:text-emerald-400' : ($assign->progress > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-500 dark:text-gray-400') }}">
                                            {{ $assign->filled_slots }} / {{ $assign->total_slots }} Slot ({{ $assign->progress }}%)
                                        </span>
                                        <span class="text-[11px] text-gray-500 dark:text-gray-400">
                                            Siswa: <strong class="text-gray-700 dark:text-gray-200">{{ $assign->complete_students }}/{{ $assign->total_siswa }}</strong>
                                        </span>
                                    </div>
                                    <div class="h-2 w-full rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                                        <div class="h-full rounded-full transition-all duration-300 {{ $assign->progress === 100 ? 'bg-emerald-500' : ($assign->progress > 0 ? 'bg-brand-500' : 'bg-gray-300 dark:bg-gray-700') }}" style="width: {{ $assign->progress }}%"></div>
                                    </div>
                                    @if($assign->progress === 100 && $assign->total_siswa > 0)
                                        <div class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold">
                                            Semua Komponen Lengkap
                                        </div>
                                    @elseif(!empty($assign->missing_components))
                                        <div class="text-[11px] leading-snug text-amber-700 dark:text-amber-400">
                                            <span class="font-semibold">Belum lengkap:</span> {{ implode(', ', $assign->missing_components) }}
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center align-top">
                                @if($assign->is_locked)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/20 px-2.5 py-1 text-[11px] font-semibold text-rose-700 dark:text-rose-400" title="Nilai telah ditinjau &amp; dikunci Admin">
                                        <i class="fa-solid fa-lock text-[10px]"></i>
                                        <span>Terkunci</span>
                                    </span>
                                    @if($assign->locked_at)
                                        <div class="mt-1 text-[10px] text-gray-400">
                                            {{ $assign->locked_at->format('d/m/Y H:i') }}
                                        </div>
                                    @endif
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 dark:bg-gray-800 px-2.5 py-1 text-[11px] font-medium text-gray-600 dark:text-gray-300">
                                        <i class="fa-solid fa-lock-open text-[10px] text-gray-400"></i>
                                        <span>Terbuka</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-end align-top">
                                <div class="inline-flex items-center justify-end gap-2">
                                    @if($assign->is_locked && empty($isAdmin))
                                        <a href="{{ route('penilaian.input', [$assign->kelas_id, $assign->mapel_id]) }}"
                                            class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-rose-200 dark:border-rose-500/30 bg-rose-50 dark:bg-rose-500/10 px-3 py-1.5 text-xs font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-500/20 transition">
                                            <i class="fa-solid fa-lock text-[11px]"></i>
                                            <span>Lihat Nilai</span>
                                        </a>
                                    @else
                                        <a href="{{ route('penilaian.input', [$assign->kelas_id, $assign->mapel_id]) }}"
                                            class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition">
                                            <i class="fa-solid fa-pen-to-square text-[11px]"></i>
                                            <span>{{ !empty($isAdmin) ? 'Tinjau & Kelola' : 'Input Nilai' }}</span>
                                        </a>
                                    @endif

                                    @if(!empty($isAdmin))
                                        <form method="POST" action="{{ route('penilaian.toggle-lock', [$assign->kelas_id, $assign->mapel_id]) }}">
                                            @csrf
                                            <input type="hidden" name="locked" value="{{ $assign->is_locked ? '0' : '1' }}">
                                            @if($assign->is_locked)
                                                <button type="submit"
                                                    class="inline-flex items-center justify-center gap-1 rounded-lg border border-emerald-200 dark:border-emerald-700/60 bg-emerald-50 dark:bg-emerald-500/10 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-500/20 transition"
                                                    title="Buka kunci nilai agar guru bisa mengedit kembali">
                                                    <i class="fa-solid fa-lock-open text-[11px]"></i>
                                                    <span>Buka</span>
                                                </button>
                                            @else
                                                <button type="submit"
                                                    class="inline-flex items-center justify-center gap-1 rounded-lg border border-rose-200 dark:border-rose-800/60 bg-rose-50 dark:bg-rose-500/10 px-2.5 py-1.5 text-xs font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-500/20 transition"
                                                    title="Kunci nilai mapel ini setelah ditinjau">
                                                    <i class="fa-solid fa-lock text-[11px]"></i>
                                                    <span>Kunci</span>
                                                </button>
                                            @endif
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ !$isGuru ? 7 : 6 }}" class="py-12 text-center">
                                <div class="text-3xl text-gray-300 dark:text-gray-600 mb-2">
                                    <i class="fa-regular fa-folder-open"></i>
                                </div>
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                    {{ $hasActiveFilter ? 'Tidak ada data penilaian yang sesuai dengan filter yang dipilih.' : 'Anda belum memiliki penugasan mata pelajaran atau kelas yang diampu.' }}
                                </p>
                                @if(!$hasActiveFilter)
                                    <p class="text-[11px] text-gray-400 mt-1">Silakan hubungi Waka Kurikulum atau Administrator untuk pemetaan tugas mengajar.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

