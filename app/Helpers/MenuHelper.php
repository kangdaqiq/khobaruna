<?php

namespace App\Helpers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class MenuHelper
{
    /**
     * Dapatkan grup navigasi berdasarkan role user yang aktif.
     */
    public static function getMenuGroups(): array
    {
        $user = Auth::user();
        $role = $user?->role ?? User::ROLE_ADMIN;

        $groups = [];

        // 1. Menu Super Admin
        if ($role === User::ROLE_ADMIN) {
            $groups[] = [
                'title' => 'Utama',
                'items' => [
                    [
                        'name' => 'Dashboard',
                        'icon' => 'dashboard',
                        'path' => '/dashboard/admin',
                    ],
                ],
            ];

            $groups[] = [
                'title' => 'Master Data',
                'items' => [
                    [
                        'name' => 'Data Guru',
                        'icon' => 'teachers',
                        'path' => '/admin/gurus',
                    ],
                    [
                        'name' => 'Data Siswa',
                        'icon' => 'students',
                        'path' => '/admin/siswas',
                    ],
                    [
                        'name' => 'Mata Pelajaran',
                        'icon' => 'subjects',
                        'path' => '/admin/mapels',
                    ],
                    [
                        'name' => 'Pembagian Tugas',
                        'icon' => 'assignment',
                        'path' => '/admin/pembagian-tugas',
                    ],
                ],
            ];

            $groups[] = [
                'title' => 'Akademik & Penilaian',
                'items' => [
                    [
                        'name' => 'Capaian & TP (CP/TP)',
                        'icon' => 'curriculum',
                        'path' => '/kurikulum/cp-tp',
                    ],
                    [
                        'name' => 'Atur KKM Kelas',
                        'icon' => 'kkm',
                        'path' => '/admin/kkm',
                    ],
                    [
                        'name' => 'Penilaian Siswa',
                        'icon' => 'grading',
                        'path' => '/penilaian',
                    ],
                    [
                        'name' => 'Rekap Absensi',
                        'icon' => 'attendance',
                        'path' => '/admin/absensi',
                    ],
                ],
            ];

            $groups[] = [
                'title' => 'Rapor',
                'items' => [
                    [
                        'name' => 'Pengaturan Rapor & TTD',
                        'icon' => 'settings',
                        'path' => '/admin/rapor-setting',
                    ],
                    [
                        'name' => 'Cetak Rapor Siswa',
                        'icon' => 'rapor',
                        'path' => '/rapor',
                    ],
                    [
                        'name' => 'Leger Nilai Kelas',
                        'icon' => 'leger',
                        'path' => '/rapor/leger',
                    ],
                ],
            ];

            $groups[] = [
                'title' => 'Sistem',
                'items' => [
                    [
                        'name' => 'Manajemen Akun',
                        'icon' => 'users',
                        'path' => '/admin/users',
                    ],
                    [
                        'name' => 'Sinkronisasi Data',
                        'icon' => 'sync',
                        'path' => '/admin/sync',
                    ],
                ],
            ];
        }
        // 2. Menu Waka Kurikulum
        elseif ($role === User::ROLE_WAKA_KURIKULUM) {
            $groups[] = [
                'title' => 'Waka Kurikulum',
                'items' => [
                    [
                        'name' => 'Dashboard Kurikulum',
                        'icon' => 'dashboard',
                        'path' => '/dashboard/waka-kurikulum',
                    ],
                    [
                        'name' => 'Data Guru',
                        'icon' => 'teachers',
                        'path' => '/admin/gurus',
                    ],
                    [
                        'name' => 'Mata Pelajaran',
                        'icon' => 'subjects',
                        'path' => '/admin/mapels',
                    ],
                    [
                        'name' => 'Pembagian Tugas',
                        'icon' => 'assignment',
                        'path' => '/admin/pembagian-tugas',
                    ],
                    [
                        'name' => 'Atur KKM Kelas',
                        'icon' => 'kkm',
                        'path' => '/admin/kkm',
                    ],
                    [
                        'name' => 'Supervisi Penilaian',
                        'icon' => 'grading',
                        'path' => '/penilaian',
                    ],
                    [
                        'name' => 'Cetak Rapor Siswa',
                        'icon' => 'rapor',
                        'path' => '/rapor',
                    ],
                    [
                        'name' => 'Leger Nilai Kelas',
                        'icon' => 'leger',
                        'path' => '/rapor/leger',
                    ],
                ],
            ];

            $groups[] = [
                'title' => 'Tugas Mengajar',
                'items' => [
                    [
                        'name' => 'Dashboard Guru',
                        'icon' => 'dashboard',
                        'path' => '/dashboard/guru',
                    ],
                    [
                        'name' => 'Capaian & TP (CP/TP)',
                        'icon' => 'curriculum',
                        'path' => '/kurikulum/cp-tp',
                    ],
                    [
                        'name' => 'Penilaian Kelas Saya',
                        'icon' => 'grading',
                        'path' => '/penilaian?mode=mengajar',
                    ],
                ],
            ];
        }
        // 3. Menu Wali Kelas
        elseif ($role === User::ROLE_WALI_KELAS) {
            $groups[] = [
                'title' => 'Wali Kelas',
                'items' => [
                    [
                        'name' => 'Dashboard Wali Kelas',
                        'icon' => 'dashboard',
                        'path' => '/dashboard/wali-kelas',
                    ],
                    [
                        'name' => 'Data Siswa Kelas',
                        'icon' => 'students',
                        'path' => '/admin/siswas',
                    ],
                    [
                        'name' => 'Rekap Presensi',
                        'icon' => 'attendance',
                        'path' => '/admin/absensi',
                    ],
                    [
                        'name' => 'Cetak Rapor Kelas',
                        'icon' => 'rapor',
                        'path' => '/rapor',
                    ],
                    [
                        'name' => 'Leger Nilai Kelas',
                        'icon' => 'leger',
                        'path' => '/rapor/leger',
                    ],
                ],
            ];

            $groups[] = [
                'title' => 'Tugas Mengajar',
                'items' => [
                    [
                        'name' => 'Dashboard Guru',
                        'icon' => 'dashboard',
                        'path' => '/dashboard/guru',
                    ],
                    [
                        'name' => 'Capaian & TP (CP/TP)',
                        'icon' => 'curriculum',
                        'path' => '/kurikulum/cp-tp',
                    ],
                    [
                        'name' => 'Penilaian Mapel & Kelas',
                        'icon' => 'grading',
                        'path' => '/penilaian',
                    ],
                ],
            ];
        }
        // 4. Menu Guru Mapel
        elseif ($role === User::ROLE_GURU) {
            $groups[] = [
                'title' => 'Menu Guru',
                'items' => [
                    [
                        'name' => 'Dashboard Guru',
                        'icon' => 'dashboard',
                        'path' => '/dashboard/guru',
                    ],
                    [
                        'name' => 'Capaian & TP (CP/TP)',
                        'icon' => 'curriculum',
                        'path' => '/kurikulum/cp-tp',
                    ],
                    [
                        'name' => 'Penilaian Mapel & Kelas',
                        'icon' => 'grading',
                        'path' => '/penilaian',
                    ],
                ],
            ];
        }
        // 5. Menu Siswa
        elseif ($role === User::ROLE_SISWA) {
            $groups[] = [
                'title' => 'Menu Siswa',
                'items' => [
                    [
                        'name' => 'Dashboard Siswa',
                        'icon' => 'dashboard',
                        'path' => '/dashboard/siswa',
                    ],
                    [
                        'name' => 'Rapor Hasil Belajar',
                        'icon' => 'rapor',
                        'path' => '#',
                    ],
                    [
                        'name' => 'Riwayat Kehadiran',
                        'icon' => 'attendance',
                        'path' => '#',
                    ],
                ],
            ];
        }

        return $groups;
    }

    public static function isActive($path): bool
    {
        if ($path === '#' || empty($path)) {
            return false;
        }

        if (str_contains($path, '?')) {
            return request()->fullUrlIs(url($path));
        }

        $trimmed = ltrim($path, '/');

        if ($trimmed === 'rapor' && request()->is('rapor/leger*')) {
            return false;
        }

        return request()->is($trimmed) || request()->is($trimmed . '/*') || request()->fullUrlIs(url($path));
    }

    public static function getIconSvg(string $iconName): string
    {
        $icons = [
            'dashboard' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3.5" y="3.5" width="7" height="7" rx="1.75" stroke="currentColor" stroke-width="1.7"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.75" stroke="currentColor" stroke-width="1.7"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.75" stroke="currentColor" stroke-width="1.7"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.75" stroke="currentColor" stroke-width="1.7"/></svg>',
            'teachers' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="9.5" cy="7.5" r="3.25" stroke="currentColor" stroke-width="1.7"/><path d="M3.5 19.25C3.5 16.3505 6.18629 14 9.5 14C12.8137 14 15.5 16.3505 15.5 19.25" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><path d="M16.25 6.5C17.7688 6.5 19 7.73122 19 9.25C19 10.7688 17.7688 12 16.25 12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><path d="M17.5 14.5C19.35 15.1 20.5 16.6 20.5 18.75" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>',
            'students' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 4L3 8.5L12 13L21 8.5L12 4Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M6.5 10.5V15.5C6.5 17.2 8.96 18.75 12 18.75C15.04 18.75 17.5 17.2 17.5 15.5V10.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M21 8.5V14.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>',
            'subjects' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4.5 5.75C4.5 4.7835 5.2835 4 6.25 4H10.5C11.3284 4 12 4.67157 12 5.5V19.5C12 18.6716 11.3284 18 10.5 18H6.25C5.2835 18 4.5 17.2165 4.5 16.25V5.75Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M19.5 5.75C19.5 4.7835 18.7165 4 17.75 4H13.5C12.6716 4 12 4.67157 12 5.5V19.5C12 18.6716 12.6716 18 13.5 18H17.75C18.7165 18 19.5 17.2165 19.5 16.25V5.75Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>',
            'assignment' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9 4.5H6.75C5.7835 4.5 5 5.2835 5 6.25V18.75C5 19.7165 5.7835 20.5 6.75 20.5H17.25C18.2165 20.5 19 19.7165 19 18.75V6.25C19 5.2835 18.2165 4.5 17.25 4.5H15" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><rect x="9" y="3" width="6" height="3.25" rx="1" stroke="currentColor" stroke-width="1.7"/><path d="M8.75 11H15.25M8.75 15H13.25" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>',
            'curriculum' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6.5 4H14.5L18.5 8V18.25C18.5 19.2165 17.7165 20 16.75 20H6.5C5.5335 20 4.75 19.2165 4.75 18.25V5.75C4.75 4.7835 5.5335 4 6.5 4Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M14 4V8.5H18.5" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M8.25 12.25H15M8.25 15.75H12.75" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>',
            'kkm' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4 7H9M13 7H20M4 12H15M19 12H20M4 17H7M11 17H20" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><circle cx="11" cy="7" r="2" stroke="currentColor" stroke-width="1.7"/><circle cx="17" cy="12" r="2" stroke="currentColor" stroke-width="1.7"/><circle cx="9" cy="17" r="2" stroke="currentColor" stroke-width="1.7"/></svg>',
            'grading' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5 19.5H19" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><rect x="6" y="11.5" width="3" height="5.5" rx="0.75" stroke="currentColor" stroke-width="1.7"/><rect x="10.5" y="8" width="3" height="9" rx="0.75" stroke="currentColor" stroke-width="1.7"/><rect x="15" y="5" width="3" height="12" rx="0.75" stroke="currentColor" stroke-width="1.7"/></svg>',
            'attendance' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3.75" y="5" width="16.5" height="15.25" rx="2.25" stroke="currentColor" stroke-width="1.7"/><path d="M8 3.25V6.5M16 3.25V6.5M3.75 9.5H20.25" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><path d="M9 14.5L11 16.5L15.25 12.25" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'settings' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.7"/><path d="M19.4 15A1.65 1.65 0 0 0 19.73 16.82L19.79 16.88A2 2 0 1 1 16.96 19.71L16.9 19.65A1.65 1.65 0 0 0 15.08 19.32A1.65 1.65 0 0 0 14.08 20.83V21A2 2 0 1 1 10.08 21V20.91A1.65 1.65 0 0 0 9 19.4A1.65 1.65 0 0 0 7.18 19.73L7.12 19.79A2 2 0 1 1 4.29 16.96L4.35 16.9A1.65 1.65 0 0 0 4.68 15.08A1.65 1.65 0 0 0 3.17 14.08H3A2 2 0 1 1 3 10.08H3.09A1.65 1.65 0 0 0 4.6 9A1.65 1.65 0 0 0 4.27 7.18L4.21 7.12A2 2 0 1 1 7.04 4.29L7.1 4.35A1.65 1.65 0 0 0 8.92 4.68H9A1.65 1.65 0 0 0 10 3.17V3A2 2 0 1 1 14 3V3.09A1.65 1.65 0 0 0 15 4.6A1.65 1.65 0 0 0 16.82 4.27L16.88 4.21A2 2 0 1 1 19.71 7.04L19.65 7.1A1.65 1.65 0 0 0 19.32 8.92V9A1.65 1.65 0 0 0 20.83 10H21A2 2 0 1 1 21 14H20.91A1.65 1.65 0 0 0 19.4 15Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'rapor' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M7 8V4.75C7 4.33579 7.33579 4 7.75 4H16.25C16.6642 4 17 4.33579 17 4.75V8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><rect x="4" y="8" width="16" height="8" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M7 13.5H17V19.25C17 19.6642 16.6642 20 16.25 20H7.75C7.33579 20 7 19.6642 7 19.25V13.5Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>',
            'leger' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3.5" y="4.5" width="17" height="15" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M3.5 9.5H20.5M3.5 14.5H20.5M9.5 9.5V19.5M15 9.5V19.5" stroke="currentColor" stroke-width="1.7"/></svg>',
            'users' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 3.25L5.25 6V11.75C5.25 16.1 8.1 19.65 12 20.75C15.9 19.65 18.75 16.1 18.75 11.75V6L12 3.25Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><circle cx="12" cy="10" r="2" stroke="currentColor" stroke-width="1.6"/><path d="M8.75 15.25C9.3 13.95 10.55 13.25 12 13.25C13.45 13.25 14.7 13.95 15.25 15.25" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
            'sync' => '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M19 8.5C17.75 5.85 15.1 4 12 4C8.1 4 4.9 6.85 4.35 10.6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><path d="M19.5 4.75V8.75H15.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M5 15.5C6.25 18.15 8.9 20 12 20C15.9 20 19.1 17.15 19.65 13.4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><path d="M4.5 19.25V15.25H8.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        ];

        return $icons[$iconName] ?? '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="8" stroke="currentColor" stroke-width="1.7"/></svg>';
    }
}
