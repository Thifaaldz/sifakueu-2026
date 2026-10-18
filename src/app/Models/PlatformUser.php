<?php

namespace App\Models;

use App\Support\Tenancy\PlatformUserDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Baris read-only direktori user lintas tenant (pusat + semua database fakultas).
 * Kunci `uid` = "<slug tenant|platform>-<id user>". Ubah data lewat PlatformUserDirectory.
 *
 * @property string $uid
 * @property int|null $tenant_id
 * @property int $user_id
 * @property string|null $roles
 */
class PlatformUser extends Model
{
    protected $table = 'platform_users';

    protected $primaryKey = 'uid';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function getConnectionName(): ?string
    {
        return PlatformUserDirectory::centralConnection();
    }

    public function newModelQuery(): Builder
    {
        return parent::newModelQuery()->fromSub(PlatformUserDirectory::query(), $this->getTable());
    }

    /**
     * @return array<int, string>
     */
    public function roleNames(): array
    {
        return array_values(array_filter(explode(',', (string) $this->roles)));
    }

    public function isCurrentUser(): bool
    {
        $user = auth()->user();

        return $user !== null && $this->tenant_id === null && (int) $this->user_id === (int) $user->getKey();
    }

    public function save(array $options = []): bool
    {
        throw new LogicException('PlatformUser bersifat read-only; gunakan PlatformUserDirectory.');
    }
}
