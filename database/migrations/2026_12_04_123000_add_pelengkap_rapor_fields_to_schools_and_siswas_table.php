<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            if (!Schema::hasColumn('schools', 'logo_yayasan')) {
                $table->string('logo_yayasan')->nullable()->after('logo');
            }
            if (!Schema::hasColumn('schools', 'nis_nss_nds')) {
                $table->string('nis_nss_nds', 50)->nullable()->after('npsn');
            }
            if (!Schema::hasColumn('schools', 'kelurahan')) {
                $table->string('kelurahan', 120)->nullable()->after('address');
            }
            if (!Schema::hasColumn('schools', 'kecamatan')) {
                $table->string('kecamatan', 120)->nullable()->after('kelurahan');
            }
            if (!Schema::hasColumn('schools', 'kota_kabupaten')) {
                $table->string('kota_kabupaten', 120)->nullable()->after('kecamatan');
            }
            if (!Schema::hasColumn('schools', 'provinsi')) {
                $table->string('provinsi', 120)->nullable()->after('kota_kabupaten');
            }
            if (!Schema::hasColumn('schools', 'website')) {
                $table->string('website', 200)->nullable()->after('provinsi');
            }
            if (!Schema::hasColumn('schools', 'email')) {
                $table->string('email', 150)->nullable()->after('website');
            }
        });

        Schema::table('siswas', function (Blueprint $table) {
            if (!Schema::hasColumn('siswas', 'tempat_lahir')) {
                $table->string('tempat_lahir', 120)->nullable()->after('kelas_nama');
            }
            if (!Schema::hasColumn('siswas', 'agama')) {
                $table->string('agama', 50)->nullable()->after('jenis_kelamin');
            }
            if (!Schema::hasColumn('siswas', 'status_keluarga')) {
                $table->string('status_keluarga', 80)->nullable()->after('agama');
            }
            if (!Schema::hasColumn('siswas', 'anak_ke')) {
                $table->string('anak_ke', 20)->nullable()->after('status_keluarga');
            }
            if (!Schema::hasColumn('siswas', 'sekolah_asal')) {
                $table->string('sekolah_asal', 150)->nullable()->after('anak_ke');
            }
            if (!Schema::hasColumn('siswas', 'diterima_di_kelas')) {
                $table->string('diterima_di_kelas', 80)->nullable()->after('sekolah_asal');
            }
            if (!Schema::hasColumn('siswas', 'diterima_tanggal')) {
                $table->date('diterima_tanggal')->nullable()->after('diterima_di_kelas');
            }
            if (!Schema::hasColumn('siswas', 'nama_ayah')) {
                $table->string('nama_ayah', 150)->nullable()->after('diterima_tanggal');
            }
            if (!Schema::hasColumn('siswas', 'nama_ibu')) {
                $table->string('nama_ibu', 150)->nullable()->after('nama_ayah');
            }
            if (!Schema::hasColumn('siswas', 'alamat_ortu')) {
                $table->text('alamat_ortu')->nullable()->after('nama_ibu');
            }
            if (!Schema::hasColumn('siswas', 'pekerjaan_ayah')) {
                $table->string('pekerjaan_ayah', 120)->nullable()->after('alamat_ortu');
            }
            if (!Schema::hasColumn('siswas', 'pekerjaan_ibu')) {
                $table->string('pekerjaan_ibu', 120)->nullable()->after('pekerjaan_ayah');
            }
            if (!Schema::hasColumn('siswas', 'nama_wali')) {
                $table->string('nama_wali', 150)->nullable()->after('pekerjaan_ibu');
            }
            if (!Schema::hasColumn('siswas', 'alamat_wali')) {
                $table->text('alamat_wali')->nullable()->after('nama_wali');
            }
            if (!Schema::hasColumn('siswas', 'telp_wali')) {
                $table->string('telp_wali', 30)->nullable()->after('alamat_wali');
            }
            if (!Schema::hasColumn('siswas', 'pekerjaan_wali')) {
                $table->string('pekerjaan_wali', 120)->nullable()->after('telp_wali');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn([
                'logo_yayasan',
                'nis_nss_nds',
                'kelurahan',
                'kecamatan',
                'kota_kabupaten',
                'provinsi',
                'website',
                'email',
            ]);
        });

        Schema::table('siswas', function (Blueprint $table) {
            $table->dropColumn([
                'tempat_lahir',
                'agama',
                'status_keluarga',
                'anak_ke',
                'sekolah_asal',
                'diterima_di_kelas',
                'diterima_tanggal',
                'nama_ayah',
                'nama_ibu',
                'alamat_ortu',
                'pekerjaan_ayah',
                'pekerjaan_ibu',
                'nama_wali',
                'alamat_wali',
                'telp_wali',
                'pekerjaan_wali',
            ]);
        });
    }
};
