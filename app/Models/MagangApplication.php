<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use AllowDynamicProperties;

/**
 * @property int 
 * @property int 
 * @property int|null 
 * @property int|null 
 * @property int|null 
 * @property int|null 
 * @property string 
 * @property string|null 
 * @property string|null 
 * @property-read \App\Models\User|null 
 * @property-read \App\Models\Rekrutmen|null 
 * @property-read \App\Models\PermohonanLayanan|null 
 * @property-read \App\Models\Dinas|null 
 * @property-read \App\Models\Bidang|null 
 */
#[AllowDynamicProperties]
class MagangApplication extends Model
{
    protected $fillable = [
        'user_id',
        'rekrutmen_id',
        'permohonan_layanan_id',
        'dinas_id',
        'bidang_id',
        'status',
        'pesan_lamaran',
        'file_surat_penerimaan',
        'catatan_admin',
        'tanggal_mulai',
        'tanggal_selesai',
        'jadwal_wfh_wfo',
        'berlaku_sampai',
        'expired_at',
        'jumlah_orang',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'berlaku_sampai' => 'date',
        'expired_at' => 'datetime',
        'jadwal_wfh_wfo' => 'array',
        'jumlah_orang' => 'integer',
    ];

    public function getJadwalWfhWfoAttribute($value)
    {
        $default = [
            'senin' => 'wfo',
            'selasa' => 'wfo',
            'rabu' => 'wfo',
            'kamis' => 'wfo',
            'jumat' => 'wfo',
        ];

        if (!$value) {
            return $default;
        }

        $decoded = is_string($value) ? json_decode($value, true) : $value;
        return array_merge($default, is_array($decoded) ? $decoded : []);
    }

    public function getTodayWorkModeAttribute()
    {
        $dayMap = [
            'Monday' => 'senin',
            'Tuesday' => 'selasa',
            'Wednesday' => 'rabu',
            'Thursday' => 'kamis',
            'Friday' => 'jumat',
            'Saturday' => 'senin',
            'Sunday' => 'senin',
        ];

        $todayKey = $dayMap[now()->format('l')] ?? 'senin';
        $jadwal = $this->jadwal_wfh_wfo;

        return strtoupper($jadwal[$todayKey] ?? 'WFO');
    }

    public function getTanggalMulaiAttribute($value)
    {
        $raw = null;
        if (!empty($value)) {
            $raw = $value;
        } elseif ($this->permohonanLayanan && !empty($this->permohonanLayanan->tanggal_mulai)) {
            $raw = $this->permohonanLayanan->tanggal_mulai;
        } elseif ($this->user && !empty($this->user->getRawOriginal('tanggal_mulai_magang'))) {
            $raw = $this->user->getRawOriginal('tanggal_mulai_magang');
        }

        if ($raw) {
            return $raw instanceof \Carbon\CarbonInterface ? $raw : \Carbon\Carbon::parse($raw);
        }

        return null;
    }

    public function getTanggalSelesaiAttribute($value)
    {
        $raw = null;
        if (!empty($value)) {
            $raw = $value;
        } elseif ($this->permohonanLayanan && !empty($this->permohonanLayanan->tanggal_selesai)) {
            $raw = $this->permohonanLayanan->tanggal_selesai;
        } elseif ($this->user && !empty($this->user->getRawOriginal('tanggal_selesai_magang'))) {
            $raw = $this->user->getRawOriginal('tanggal_selesai_magang');
        }

        if ($raw) {
            return $raw instanceof \Carbon\CarbonInterface ? $raw : \Carbon\Carbon::parse($raw);
        }

        return null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function dinas()
    {
        return $this->belongsTo(Dinas::class);
    }

    public function bidang()
    {
        return $this->belongsTo(Bidang::class);
    }

    public function rekrutmen()
    {
        return $this->belongsTo(Rekrutmen::class);
    }

    public function permohonanLayanan()
    {
        return $this->belongsTo(PermohonanLayanan::class);
    }

    public function absensis()
    {
        return $this->hasMany(\App\Models\Simalam\Absensi::class, 'user_id', 'user_id');
    }

    public function jurnals()
    {
        return $this->hasMany(Jurnal::class);
    }
}
