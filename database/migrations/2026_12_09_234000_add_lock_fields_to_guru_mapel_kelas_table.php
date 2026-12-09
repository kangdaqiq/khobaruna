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
        Schema::table('guru_mapel_kelas', function (Blueprint $table) {
            if (!Schema::hasColumn('guru_mapel_kelas', 'is_locked')) {
                $table->boolean('is_locked')->default(false)->after('bobot_sas');
            }
            if (!Schema::hasColumn('guru_mapel_kelas', 'locked_at')) {
                $table->timestamp('locked_at')->nullable()->after('is_locked');
            }
            if (!Schema::hasColumn('guru_mapel_kelas', 'locked_by')) {
                $table->foreignId('locked_by')->nullable()->after('locked_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('guru_mapel_kelas', function (Blueprint $table) {
            if (Schema::hasColumn('guru_mapel_kelas', 'locked_by')) {
                $table->dropConstrainedForeignId('locked_by');
            }
            if (Schema::hasColumn('guru_mapel_kelas', 'locked_at')) {
                $table->dropColumn('locked_at');
            }
            if (Schema::hasColumn('guru_mapel_kelas', 'is_locked')) {
                $table->dropColumn('is_locked');
            }
        });
    }
};
