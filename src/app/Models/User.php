<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAvatar
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory,HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'fakultas_id',
        'program_studi_id',
        'avatar_url',
        'name',
        'email',
        'phone',
        'password',
        'status',
    ];

    public function getConnectionName(): ?string
    {
        return app(\App\Support\Tenancy\TenantContext::class)->get()?->database_name ? 'tenant' : parent::getConnectionName();
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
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
        ];
    }

    public function getFilamentAvatarUrl(): ?string
    {
        if ($this->avatar_url) {
            return asset('storage/' . $this->avatar_url);
        } else {
            $hash = md5(strtolower(trim($this->email)));

            return 'https://www.gravatar.com/avatar/' . $hash . '?d=mp&r=g&s=250';
        }
    }

    /**
     * Akses panel ditentukan policy `access-panel` (lihat PanelAccess::PANEL_ROLES).
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return \Illuminate\Support\Facades\Gate::forUser($this)->allows('access-panel', $panel->getId());
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function fakultas(): BelongsTo
    {
        return $this->belongsTo(Fakultas::class);
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class);
    }

    /**
     * ID prodi yang boleh dilihat user di panel admin/pimpinan.
     * null = seluruh universitas (Admin Universitas / user tanpa unit).
     *
     * @return array<int, int>|null
     */
    public function scopedProgramStudiIds(): ?array
    {
        if ($this->program_studi_id) {
            return [(int) $this->program_studi_id];
        }

        if ($this->fakultas_id) {
            return once(fn () => ProgramStudi::query()
                ->where('fakultas_id', $this->fakultas_id)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all());
        }

        return null;
    }

    /**
     * @return array<int, int>|null
     */
    public function scopedFakultasIds(): ?array
    {
        if ($this->fakultas_id) {
            return [(int) $this->fakultas_id];
        }

        if ($this->program_studi_id) {
            return once(fn () => array_values(array_filter([(int) ProgramStudi::query()->whereKey($this->program_studi_id)->value('fakultas_id')])));
        }

        return null;
    }

    public function mahasiswa(): HasOne
    {
        return $this->hasOne(Mahasiswa::class);
    }

    public function dosen(): HasOne
    {
        return $this->hasOne(Dosen::class);
    }
}
