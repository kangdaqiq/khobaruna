<?php

use App\Models\AbsensiSiswa;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\School;
use App\Models\Siswa;
use App\Models\SyncLog;
use App\Models\User;
use App\Services\SispendikSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('sispendik sync updates existing siswa biodata by nis without altering id, relations, nilai, or absensi', function () {
    $school = School::create([
        'sync_id' => 6,
        'name' => 'SMK Assuniyah Tumijajar',
    ]);

    $kelas = Kelas::create([
        'sync_id' => 101,
        'school_id' => $school->id,
        'nama_kelas' => 'X TKJ 1',
        'tingkat' => 'X',
    ]);

    $mapel = Mapel::create([
        'sync_id' => 201,
        'school_id' => $school->id,
        'nama_mapel' => 'Matematika',
    ]);

    $guru = Guru::create([
        'sync_id' => 301,
        'school_id' => $school->id,
        'nama' => 'Pak Guru',
    ]);

    $studentUser = User::create([
        'name' => 'Alya Lama',
        'username' => '20260001',
        'email' => '20260001@siswa.local',
        'role' => User::ROLE_SISWA,
        'password' => Hash::make('siswa123'),
        'is_active' => true,
    ]);

    $siswa = Siswa::create([
        'sync_id' => 777,
        'user_id' => $studentUser->id,
        'school_id' => $school->id,
        'kelas_id' => $kelas->id,
        'kelas_nama' => 'X TKJ 1',
        'nama' => 'Alya Lama',
        'nis' => '20260001',
        'nisn' => null,
        'tempat_lahir' => 'Salah Kota',
        'tgl_lahir' => '2000-01-01',
        'jenis_kelamin' => 'Laki-laki',
        'alamat' => 'Alamat Lama',
        'diterima_di_kelas' => 'X TKJ 1',
    ]);

    $nilai = Nilai::create([
        'school_id' => $school->id,
        'siswa_id' => $siswa->id,
        'kelas_id' => $kelas->id,
        'mapel_id' => $mapel->id,
        'guru_id' => $guru->id,
        'nilai_uts' => 84,
        'nilai_uas' => 90,
        'nilai_akhir' => 87,
        'tahun_ajaran' => '2025/2026',
        'semester' => '2',
    ]);

    $absensi = AbsensiSiswa::create([
        'school_id' => $school->id,
        'siswa_id' => $siswa->id,
        'kelas_id' => $kelas->id,
        'tahun_ajaran' => '2025/2026',
        'semester' => '2',
        'start_date' => '2026-01-01',
        'end_date' => '2026-06-30',
        'masuk' => 95,
        'hadir' => 94,
        'terlambat' => 1,
        'izin' => 2,
        'sakit' => 1,
        'alpha' => 0,
        'bolos' => 0,
        'total_hari' => 98,
        'persentase' => 96.94,
    ]);

    Http::fake([
        'https://sispendik.test/api/v1/peserta-didik*' => Http::sequence()
            ->push([
                'status' => 'success',
                'data' => [
                    [
                        'id' => 9999,
                        'nis' => '20260001',
                        'nisn' => '0101122334',
                        'nama' => 'Alya Naila Dapodik',
                        'jenis_kelamin' => 'P',
                        'tempat_lahir' => 'Tulang Bawang Barat',
                        'tanggal_lahir' => '2010-07-02',
                        'agama' => 'Islam',
                        'no_telp' => '081234567890',
                        'sekolah_asal' => 'SMPN 1 Tumijajar',
                        'status_anak' => 'kandung',
                        'anak_ke' => 2,
                        'alamat' => [
                            'singkat' => null,
                            'detail' => 'Jl. Merdeka No. 10',
                            'rt' => '001',
                            'rw' => '002',
                            'desa' => 'Daya Murni',
                            'kecamatan' => 'Tumijajar',
                            'kabupaten' => 'Tulang Bawang Barat',
                            'provinsi' => 'Lampung',
                            'kode_pos' => '34692',
                        ],
                        'orang_tua' => [
                            'ayah' => [
                                'nama' => 'Eko Prasetyo',
                                'pekerjaan' => 'Wiraswasta',
                                'no_telp' => '081111222333',
                            ],
                            'ibu' => [
                                'nama' => 'Siti Aminah',
                                'pekerjaan' => 'Ibu Rumah Tangga',
                                'no_telp' => '081222333444',
                            ],
                            'wali' => [
                                'nama' => null,
                                'pekerjaan' => null,
                                'no_telp' => null,
                            ],
                            'alamat' => [
                                'sama_dengan_siswa' => true,
                                'detail' => null,
                            ],
                        ],
                    ],
                ],
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 2,
                    'per_page' => 500,
                    'total' => 2,
                ],
            ], 200)
            ->push([
                'status' => 'success',
                'data' => [
                    [
                        'id' => 10000,
                        'nis' => '99999999',
                        'nisn' => '0099999999',
                        'nama' => 'Siswa Tidak Ada Di E-Rapor',
                        'jenis_kelamin' => 'L',
                    ],
                ],
                'meta' => [
                    'current_page' => 2,
                    'last_page' => 2,
                    'per_page' => 500,
                    'total' => 2,
                ],
            ], 200),
    ]);

    config([
        'services.sispendik.api_url' => 'https://sispendik.test',
        'services.sispendik.api_key' => 'secret-sispendik-key',
    ]);

    $service = app(SispendikSyncService::class);
    $result = $service->syncBiodata();

    expect($result['success'])->toBeTrue();
    expect($result['stats'])->toMatchArray([
        'total_from_api' => 2,
        'matched' => 1,
        'updated' => 1,
        'unchanged' => 0,
        'not_found' => 1,
    ]);

    // Tidak ada siswa baru dibuat, jumlah siswa tetap 1
    expect(Siswa::count())->toBe(1);

    $freshSiswa = $siswa->fresh();
    expect($freshSiswa->id)->toBe($siswa->id);
    expect($freshSiswa->sync_id)->toBe(777);
    expect($freshSiswa->kelas_id)->toBe($kelas->id);
    expect($freshSiswa->kelas_nama)->toBe('X TKJ 1');
    expect($freshSiswa->user_id)->toBe($studentUser->id);

    // Biodata terupdate dari Sispendik
    expect($freshSiswa->nisn)->toBe('0101122334');
    expect($freshSiswa->nama)->toBe('Alya Naila Dapodik');
    expect($freshSiswa->jenis_kelamin)->toBe('Perempuan');
    expect($freshSiswa->tempat_lahir)->toBe('Tulang Bawang Barat');
    expect($freshSiswa->tgl_lahir)->toBe('2010-07-02');
    expect($freshSiswa->agama)->toBe('Islam');
    expect($freshSiswa->status_keluarga)->toBe('Anak Kandung');
    expect((string) $freshSiswa->anak_ke)->toBe('2');
    expect($freshSiswa->sekolah_asal)->toBe('SMPN 1 Tumijajar');
    expect($freshSiswa->no_wa)->toBe('081234567890');
    expect($freshSiswa->nama_ayah)->toBe('Eko Prasetyo');
    expect($freshSiswa->pekerjaan_ayah)->toBe('Wiraswasta');
    expect($freshSiswa->nama_ibu)->toBe('Siti Aminah');
    expect($freshSiswa->pekerjaan_ibu)->toBe('Ibu Rumah Tangga');
    expect($freshSiswa->wa_ortu)->toBe('081111222333');
    expect($freshSiswa->alamat)->toContain('Jl. Merdeka No. 10');
    expect($freshSiswa->alamat)->toContain('RT 001/RW 002');
    expect($freshSiswa->alamat)->toContain('Daya Murni');
    expect($freshSiswa->alamat_ortu)->toBe($freshSiswa->alamat);
    // Field manual E-Rapor yang tidak dikirim Sispendik tidak hilang
    expect($freshSiswa->diterima_di_kelas)->toBe('X TKJ 1');

    // Nama akun login ikut selaras tanpa mengubah username/password
    expect($studentUser->fresh()->name)->toBe('Alya Naila Dapodik');
    expect($studentUser->fresh()->username)->toBe('20260001');

    // Nilai & Absensi yang sudah diinput tetap utuh
    expect($nilai->fresh()->nilai_akhir)->toBe(87.0);
    expect($nilai->fresh()->siswa_id)->toBe($siswa->id);
    expect($absensi->fresh()->masuk)->toBe(95);
    expect($absensi->fresh()->siswa_id)->toBe($siswa->id);

    // SyncLog tercatat
    expect(SyncLog::where('status', 'success')->count())->toBe(1);
});

test('admin sync sispendik route triggers biodata sync and flashes success message', function () {
    $admin = User::create([
        'name' => 'Admin',
        'username' => 'admin_sync',
        'email' => 'admin_sync@example.com',
        'role' => User::ROLE_ADMIN,
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);

    $siswa = Siswa::create([
        'nama' => 'Budi Lama',
        'nis' => '20250002',
        'nisn' => null,
    ]);

    Http::fake([
        'https://sispendik.test/api/v1/peserta-didik*' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'nis' => '20250002',
                    'nisn' => '0099887766',
                    'nama' => 'Budi Santoso',
                    'jenis_kelamin' => 'L',
                ],
            ],
            'meta' => [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => 500,
                'total' => 1,
            ],
        ], 200),
    ]);

    $this->actingAs($admin)
        ->from(route('admin.sync.index'))
        ->post(route('admin.sync.sispendik'), [
            'api_url' => 'https://sispendik.test',
            'api_key' => 'token-uji-123',
            'status' => 'aktif',
        ])
        ->assertRedirect(route('admin.sync.index'))
        ->assertSessionHas('success');

    expect($siswa->fresh()->nisn)->toBe('0099887766');
    expect($siswa->fresh()->nama)->toBe('Budi Santoso');
    expect($siswa->fresh()->jenis_kelamin)->toBe('Laki-laki');
});
