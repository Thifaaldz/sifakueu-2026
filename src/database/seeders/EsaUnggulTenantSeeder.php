<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use App\Services\Sifak\TenantProvisioningService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Tenant = universitas. Universitas Esa Unggul menjadi tenant pertama (subdomain
 * dan database sendiri); fakultas & prodi di-seed di dalam tenant oleh
 * FasilkomAcademicSeeder.
 */
class EsaUnggulTenantSeeder extends Seeder
{
    public const NAME = 'Universitas Esa Unggul';

    public const CODE = 'UEU';

    public const ADMIN_NAME = 'Admin Universitas Esa Unggul';

    public const ADMIN_EMAIL = 'admin.ueu@sifak.local';

    public function run(): void
    {
        $superAdmin = User::updateOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'tenant_id' => null,
                'name' => 'Super Admin SIFAK',
                'password' => Hash::make('password'),
                'status' => 'active',
            ]
        );
        $superAdmin->syncRoles(['super_admin']);

        $tenantService = app(TenantProvisioningService::class);
        $slug = config('sifak.default_tenant_slug', 'ueu');

        $tenant = Tenant::query()->where('slug', $slug)->first()
            ?? $tenantService->provision([
                'name' => self::NAME,
                'code' => self::CODE,
                'slug' => $slug,
                'admin_name' => self::ADMIN_NAME,
                'admin_email' => self::ADMIN_EMAIL,
                'admin_password' => 'password',
                'status' => 'active',
            ], $superAdmin);

        $tenant->forceFill([
            'name' => self::NAME,
            'code' => self::CODE,
            'slug' => $slug,
            'subdomain' => $tenantService->subdomain($slug),
            'database_name' => $tenant->database_name ?: $tenantService->databaseName($slug),
            'database_connection' => 'tenant',
            'status' => 'active',
        ])->save();

        $tenantService->provisionDatabase($tenant, [
            'admin_name' => self::ADMIN_NAME,
            'admin_email' => self::ADMIN_EMAIL,
            'admin_password' => 'password',
        ]);
    }
}
