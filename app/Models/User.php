<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use App\Models\Dinas;
use App\Models\Bidang;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $role
 * @property string $name
 * @property string $email
 * @property string|null $program_studi
 * @property string|null $asal_instansi
 * @property string|null $nim
 * @property int|null $dinas_id
 * @property int|null $bidang_id
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'username',
        'pembimbing_magang_id',
        'pembimbing_magang',
        'bidang_magang',
        'tanggal_mulai_magang',
        'tanggal_selesai_magang',
        'status_akun',
        'email_verified_at',
        'activation_token',
        'grup',
        'sertifikat_file_path',
        'sertifikat_file_name',
        'sertifikat_file_mime',
        'sertifikat_diunggah_pada',
        'name',
        'email',
        'password',
        'role',
        'dinas_id',
        'bidang_id',
        'nik',
        'no_hp',
        'tempat_lahir',
        'tanggal_lahir',
        'asal_instansi',
        'program_studi',
        'nim',
        'alamat',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'tanggal_mulai_magang' => 'date',
            'tanggal_selesai_magang' => 'date',
        ];
    }

    public function dinas(): BelongsTo
    {
        return $this->belongsTo(Dinas::class);
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function getNamaAttribute(): string
    {
        return (string) ($this->attributes['name'] ?? '');
    }

    public function getTanggalMulaiMagangAttribute($value)
    {
        $raw = null;
        if (!empty($value)) {
            $raw = $value;
        } else {
            $magang = $this->magangApplications()->whereNotNull('tanggal_mulai')->latest()->first()
                ?? $this->magangApplications()->latest()->first();
            if ($magang && !empty($magang->tanggal_mulai)) {
                $raw = $magang->tanggal_mulai;
            } else {
                $permohonan = $this->permohonanLayanans()->whereNotNull('tanggal_mulai')->latest()->first();
                $raw = $permohonan?->tanggal_mulai;
            }
        }

        if ($raw) {
            return $raw instanceof \Carbon\CarbonInterface ? $raw : \Carbon\Carbon::parse($raw);
        }

        return null;
    }

    public function getTanggalSelesaiMagangAttribute($value)
    {
        $raw = null;
        if (!empty($value)) {
            $raw = $value;
        } else {
            $magang = $this->magangApplications()->whereNotNull('tanggal_selesai')->latest()->first()
                ?? $this->magangApplications()->latest()->first();
            if ($magang && !empty($magang->tanggal_selesai)) {
                $raw = $magang->tanggal_selesai;
            } else {
                $permohonan = $this->permohonanLayanans()->whereNotNull('tanggal_selesai')->latest()->first();
                $raw = $permohonan?->tanggal_selesai;
            }
        }

        if ($raw) {
            return $raw instanceof \Carbon\CarbonInterface ? $raw : \Carbon\Carbon::parse($raw);
        }

        return null;
    }

    public function getIdentifierLabelAttribute(): string
    {
        $instansi = strtolower($this->asal_instansi ?? '');
        if (str_contains($instansi, 'sekolah') || str_contains($instansi, 'smk') || str_contains($instansi, 'sma') || str_contains($instansi, 'smp') || str_contains($instansi, 'mts') || str_contains($instansi, 'man') || str_contains($instansi, 'mas')) {
            return 'NIS';
        }
        return 'NIM / NPM';
    }

    // SIMALAM Relations
    public function absensi()
    {
        return $this->hasMany(\App\Models\Simalam\Absensi::class, 'user_id');
    }

    public function absensiSimalam()
    {
        return $this->hasMany(\App\Models\Simalam\Absensi::class, 'user_id');
    }

    public function jadwalMingguan()
    {
        return $this->hasOne(\App\Models\Simalam\JadwalMingguan::class, 'user_id');
    }

    public function pembimbingMagang()
    {
        return $this->belongsTo(\App\Models\Simalam\PembimbingMagang::class, 'pembimbing_magang_id');
    }

    public function projects()
    {
        return $this->hasMany(\App\Models\Simalam\Project::class, 'user_id');
    }

    public function timelineProjects()
    {
        return $this->belongsToMany(\App\Models\Simalam\Project::class, 'md_project_user', 'user_id', 'project_id')
            ->withTimestamps();
    }

    public function projectDayAssignments()
    {
        return $this->hasMany(\App\Models\Simalam\ProjectDayAssignment::class, 'user_id');
    }

    public function projectModules()
    {
        return $this->belongsToMany(\App\Models\Simalam\ProjectModule::class, 'module_members', 'user_id', 'module_id')
            ->withTimestamps();
    }

    public function taskParticipants()
    {
        return $this->hasMany(\App\Models\Simalam\ProjectTaskParticipant::class, 'user_id');
    }

    public function workSubmissions()
    {
        return $this->hasMany(\App\Models\Simalam\WorkSubmission::class, 'user_id');
    }

    public function magangApplications()
    {
        return $this->hasMany(MagangApplication::class);
    }

    public function permohonanLayanans()
    {
        return $this->hasMany(PermohonanLayanan::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'superadmin'], true);
    }

    public function isDinas(): bool
    {
        return $this->role === 'dinas';
    }

    public function isBidang(): bool
    {
        return $this->role === 'bidang';
    }

    public function isUser(): bool
    {
        return in_array($this->role, ['user', 'peserta'], true);
    }

    public function isKesbangpol(): bool
    {
        return $this->isAdmin() || $this->role === 'kesbangpol';
    }
}
