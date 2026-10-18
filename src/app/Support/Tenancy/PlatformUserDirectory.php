<?php

namespace App\Support\Tenancy;

use App\Models\PlatformUser;
use App\Models\Security\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Direktori user lintas tenant untuk panel Super Admin.
 *
 * User tiap fakultas tersimpan di database tenant masing-masing, sehingga daftar
 * gabungan dibangun dari UNION `users` database pusat + seluruh database tenant
 * (satu server MariaDB). Perubahan data dijalankan di konteks tenant pemiliknya.
 */
class PlatformUserDirectory
{
    public const PLATFORM_KEY = 'platform';

    /** @var Collection<int, Tenant>|null */
    private static ?Collection $tenants = null;

    public static function centralConnection(): string
    {
        return config('database.default');
    }

    /**
     * Tenant yang database-nya sudah terprovisi dan memiliki tabel users.
     *
     * @return Collection<int, Tenant>
     */
    public static function tenants(): Collection
    {
        if (self::$tenants !== null) {
            return self::$tenants;
        }

        $connection = DB::connection(self::centralConnection());

        $provisioned = collect($connection->select(
            "select table_schema from information_schema.tables where table_name = 'users'"
        ))->pluck('table_schema')->all();

        return self::$tenants = Tenant::on(self::centralConnection())
            ->whereNotNull('database_name')
            ->orderBy('name')
            ->get()
            ->filter(fn (Tenant $tenant) => preg_match('/^[A-Za-z0-9_]+$/', $tenant->database_name)
                && in_array($tenant->database_name, $provisioned, true))
            ->values();
    }

    public static function flush(): void
    {
        self::$tenants = null;
    }

    public static function query(): Builder
    {
        $query = self::selectUsers(null, DB::connection(self::centralConnection())->getDatabaseName());

        foreach (self::tenants() as $tenant) {
            $query->unionAll(self::selectUsers($tenant, $tenant->database_name));
        }

        return $query;
    }

    private static function selectUsers(?Tenant $tenant, string $database): Builder
    {
        $db = '`' . str_replace('`', '', $database) . '`';

        return DB::connection(self::centralConnection())->query()
            ->fromRaw("{$db}.`users` as u")
            ->selectRaw(
                "concat(?, '-', u.id) as uid, ? as tenant_id, ? as tenant_name, ? as tenant_slug,
                u.id as user_id, u.name, u.email, u.phone, u.status, u.avatar_url, u.created_at,
                (select group_concat(r.name order by r.name separator ',')
                    from {$db}.`model_has_roles` mhr
                    join {$db}.`roles` r on r.id = mhr.role_id
                    where mhr.model_id = u.id and mhr.model_type = ?) as roles",
                [
                    $tenant?->slug ?? self::PLATFORM_KEY,
                    $tenant?->id,
                    $tenant?->name ?? 'Platform',
                    $tenant?->slug,
                    User::class,
                ]
            );
    }

    /**
     * Jalankan callback di konteks database tenant (null = database pusat).
     */
    public static function within(?Tenant $tenant, callable $callback): mixed
    {
        $context = app(TenantContext::class);
        $previous = $context->get();

        $tenant ? $context->set($tenant) : $context->clear();

        try {
            return $callback();
        } finally {
            $previous ? $context->set($previous) : $context->clear();
        }
    }

    public static function tenantFor(PlatformUser $record): ?Tenant
    {
        return $record->tenant_id ? Tenant::on(self::centralConnection())->find($record->tenant_id) : null;
    }

    /**
     * @return array<string, string>
     */
    public static function roleOptions(?Tenant $tenant): array
    {
        return self::within($tenant, fn () => Role::query()->orderBy('name')->pluck('name', 'name')->all());
    }

    public static function emailTaken(?Tenant $tenant, string $email, ?int $ignoreUserId = null): bool
    {
        return self::within($tenant, fn () => User::query()
            ->where('email', $email)
            ->when($ignoreUserId, fn ($query) => $query->whereKeyNot($ignoreUserId))
            ->exists());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function create(?Tenant $tenant, array $data): string
    {
        $userId = self::within($tenant, function () use ($tenant, $data) {
            $user = User::create([
                'tenant_id' => $tenant?->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'] ?? 'active',
                'password' => $data['password'],
            ]);

            $user->syncRoles($data['roles'] ?? []);

            return $user->getKey();
        });

        return ($tenant?->slug ?? self::PLATFORM_KEY) . '-' . $userId;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function update(PlatformUser $record, array $data): void
    {
        self::within(self::tenantFor($record), function () use ($record, $data) {
            $user = User::query()->findOrFail($record->user_id);

            $user->fill(collect($data)->only(['name', 'email', 'phone', 'status'])->all());

            if (filled($data['password'] ?? null)) {
                $user->password = $data['password'];
            }

            $user->save();
            $user->syncRoles($data['roles'] ?? []);
        });
    }

    public static function delete(PlatformUser $record): void
    {
        self::within(self::tenantFor($record), fn () => User::query()->find($record->user_id)?->delete());
    }
}
