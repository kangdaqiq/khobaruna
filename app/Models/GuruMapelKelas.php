<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuruMapelKelas extends Model
{
    protected $table = 'guru_mapel_kelas';

    protected $fillable = [
        'school_id',
        'guru_id',
        'mapel_id',
        'kelas_id',
        'tahun_ajaran',
        'semester',
        'jumlah_sumatif',
        'bobot_harian',
        'bobot_sts',
        'bobot_sas',
        'is_locked',
        'locked_at',
        'locked_by',
        'sync_id',
    ];

    protected $casts = [
        'jumlah_sumatif' => 'integer',
        'bobot_harian' => 'integer',
        'bobot_sts' => 'integer',
        'bobot_sas' => 'integer',
        'is_locked' => 'boolean',
        'locked_at' => 'datetime',
    ];

    public function school()
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function mapel()
    {
        return $this->belongsTo(Mapel::class, 'mapel_id');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function lockedBy()
    {
        return $this->belongsTo(User::class, 'locked_by');
    }
}

