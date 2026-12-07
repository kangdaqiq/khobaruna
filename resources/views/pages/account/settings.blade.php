@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <x-common.page-breadcrumb pageTitle="Account Settings" />

        <!-- Ringkasan Akun Aktif -->
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs lg:p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-full border border-brand-200 bg-brand-50 text-lg font-bold text-brand-600 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-400">
                        @if(!empty($user->avatar))
                            <img src="{{ asset('storage/' . $user->avatar) }}" alt="{{ $user->name }}" class="h-full w-full object-cover" />
                        @else
                            {{ $user->initials }}
                        @endif
                    </div>
                    <div class="text-start">
                        <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">
                            {{ $user->name }}
                        </h3>
                        <div class="mt-1 flex flex-wrap items-center gap-2 text-theme-xs">
                            <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 font-medium text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                                {{ $user->role_label }}
                            </span>
                            <span class="text-gray-500 dark:text-gray-400">
                                Username: <span class="font-medium text-gray-700 dark:text-gray-300">{{ $user->username ?? '-' }}</span>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="text-start sm:text-end">
                    <p class="text-theme-xs text-gray-500 dark:text-gray-400">Email Terdaftar</p>
                    <p class="mt-0.5 text-theme-sm font-medium text-gray-800 dark:text-white/90">
                        {{ $user->email ?: 'Belum diatur' }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Form Ganti Email & Ganti Password -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Card 1: Ganti Email -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs lg:p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="mb-5 flex items-center gap-3 border-b border-gray-100 pb-4 dark:border-gray-800">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M4 6.75C4 5.7835 4.7835 5 5.75 5H18.25C19.2165 5 20 5.7835 20 6.75V17.25C20 18.2165 19.2165 19 18.25 19H5.75C4.7835 19 4 18.2165 4 17.25V6.75Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M4.5 7L11.1213 12.1499C11.6382 12.5519 12.3618 12.5519 12.8787 12.1499L19.5 7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                    <div class="text-start">
                        <h4 class="text-base font-semibold text-gray-800 dark:text-white/90">
                            Ubah Alamat Email
                        </h4>
                        <p class="text-theme-xs text-gray-500 dark:text-gray-400">
                            Perbarui alamat email yang digunakan untuk akun dan login Anda.
                        </p>
                    </div>
                </div>

                @if (session('success_email'))
                    <div class="mb-5 flex items-center gap-2.5 rounded-xl border border-success-200 bg-success-50 p-3.5 text-theme-xs font-medium text-success-700 dark:border-success-500/30 dark:bg-success-500/15 dark:text-success-400">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                        </svg>
                        <span>{{ session('success_email') }}</span>
                    </div>
                @endif

                <form action="{{ route('account.settings.email') }}" method="POST" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="account_email" class="mb-1.5 block text-start text-sm font-medium text-gray-700 dark:text-gray-300">
                            Alamat Email <span class="text-error-500">*</span>
                        </label>
                        <input
                            type="email"
                            id="account_email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            required
                            autocomplete="email"
                            placeholder="nama@sekolah.sch.id"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 @error('email') border-error-500 focus:border-error-500 focus:ring-error-500/10 dark:border-error-500 @else border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700 dark:focus:border-brand-800 @enderror"
                        />
                        @error('email')
                            <p class="mt-1.5 text-start text-theme-xs text-error-500 dark:text-error-400">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div class="flex justify-end pt-2">
                        <button
                            type="submit"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600 focus:ring-3 focus:ring-brand-500/20 focus:outline-hidden"
                        >
                            Simpan Email
                        </button>
                    </div>
                </form>
            </div>

            <!-- Card 2: Ganti Password -->
            <div
                x-data="{ showCurrent: false, showNew: false, showConfirm: false }"
                class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs lg:p-6 dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <div class="mb-5 flex items-center gap-3 border-b border-gray-100 pb-4 dark:border-gray-800">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M16.5 10.5V7.5C16.5 5.01472 14.4853 3 12 3C9.51472 3 7.5 5.01472 7.5 7.5V10.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                            <rect x="5" y="10.5" width="14" height="10.5" rx="2.5" stroke="currentColor" stroke-width="1.5" />
                            <circle cx="12" cy="15.75" r="1.25" fill="currentColor" />
                        </svg>
                    </div>
                    <div class="text-start">
                        <h4 class="text-base font-semibold text-gray-800 dark:text-white/90">
                            Ubah Password
                        </h4>
                        <p class="text-theme-xs text-gray-500 dark:text-gray-400">
                            Gunakan password yang kuat minimal 6 karakter untuk keamanan akun Anda.
                        </p>
                    </div>
                </div>

                @if (session('success_password'))
                    <div class="mb-5 flex items-center gap-2.5 rounded-xl border border-success-200 bg-success-50 p-3.5 text-theme-xs font-medium text-success-700 dark:border-success-500/30 dark:bg-success-500/15 dark:text-success-400">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                        </svg>
                        <span>{{ session('success_password') }}</span>
                    </div>
                @endif

                <form action="{{ route('account.settings.password') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <!-- Password Saat Ini -->
                    <div>
                        <label for="current_password" class="mb-1.5 block text-start text-sm font-medium text-gray-700 dark:text-gray-300">
                            Password Saat Ini <span class="text-error-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                :type="showCurrent ? 'text' : 'password'"
                                id="current_password"
                                name="current_password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan password saat ini"
                                class="h-11 w-full rounded-lg border bg-transparent ps-4 pe-11 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 @error('current_password') border-error-500 focus:border-error-500 focus:ring-error-500/10 dark:border-error-500 @else border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700 dark:focus:border-brand-800 @enderror"
                            />
                            <button
                                type="button"
                                @click="showCurrent = !showCurrent"
                                class="absolute inset-y-0 end-0 flex items-center pe-3.5 text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300"
                                aria-label="Toggle password saat ini"
                            >
                                <i class="fa-regular text-sm" :class="showCurrent ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                        @error('current_password')
                            <p class="mt-1.5 text-start text-theme-xs text-error-500 dark:text-error-400">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <!-- Password Baru -->
                    <div>
                        <label for="new_password" class="mb-1.5 block text-start text-sm font-medium text-gray-700 dark:text-gray-300">
                            Password Baru <span class="text-error-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                :type="showNew ? 'text' : 'password'"
                                id="new_password"
                                name="password"
                                required
                                minlength="6"
                                autocomplete="new-password"
                                placeholder="Minimal 6 karakter"
                                class="h-11 w-full rounded-lg border bg-transparent ps-4 pe-11 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 @error('password') border-error-500 focus:border-error-500 focus:ring-error-500/10 dark:border-error-500 @else border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700 dark:focus:border-brand-800 @enderror"
                            />
                            <button
                                type="button"
                                @click="showNew = !showNew"
                                class="absolute inset-y-0 end-0 flex items-center pe-3.5 text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300"
                                aria-label="Toggle password baru"
                            >
                                <i class="fa-regular text-sm" :class="showNew ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-start text-theme-xs text-error-500 dark:text-error-400">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <!-- Konfirmasi Password Baru -->
                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-start text-sm font-medium text-gray-700 dark:text-gray-300">
                            Konfirmasi Password Baru <span class="text-error-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                :type="showConfirm ? 'text' : 'password'"
                                id="password_confirmation"
                                name="password_confirmation"
                                required
                                minlength="6"
                                autocomplete="new-password"
                                placeholder="Ulangi password baru"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent ps-4 pe-11 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800"
                            />
                            <button
                                type="button"
                                @click="showConfirm = !showConfirm"
                                class="absolute inset-y-0 end-0 flex items-center pe-3.5 text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300"
                                aria-label="Toggle konfirmasi password baru"
                            >
                                <i class="fa-regular text-sm" :class="showConfirm ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button
                            type="submit"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600 focus:ring-3 focus:ring-brand-500/20 focus:outline-hidden"
                        >
                            Simpan Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
