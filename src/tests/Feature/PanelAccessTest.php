<?php

use App\Models\Tenant;
use App\Models\User;
use App\Support\Access\PanelAccess;
use App\Support\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;

it('serves one shared login page per host and redirects role panel logins to it', function () {
    $this->withServerVariables([
        'HTTP_HOST' => 'sifakueu.test',
        'HTTPS' => 'on',
    ])->get('/admin/login')->assertOk()->assertSee('Masuk ke SIFAK');

    $this->withServerVariables([
        'HTTP_HOST' => 'ueu.sifakueu.test',
        'HTTPS' => 'on',
    ])->get('/admin/login')->assertOk()->assertSee('Masuk ke SIFAK');

    foreach (['dosen', 'mahasiswa', 'pimpinan'] as $path) {
        $this->withServerVariables([
            'HTTP_HOST' => 'ueu.sifakueu.test',
            'HTTPS' => 'on',
        ])->get("/{$path}/login")->assertRedirectContains('/admin/login');
    }

    $this->withServerVariables([
        'HTTP_HOST' => 'ueu.sifakueu.test',
        'HTTPS' => 'on',
    ])->get('/login')->assertRedirectContains('/admin/login');
});

it('routes every registered role to exactly its home panel after the shared login', function (array $roles, ?string $home) {
    app(TenantContext::class)->set(new Tenant(['slug' => 'ueu']));

    expect(PanelAccess::homePanelId(panelAccessUser($roles)))->toBe($home);

    app(TenantContext::class)->clear();
})->with([
    'admin universitas' => [['admin_universitas'], 'admin'],
    'admin fakultas' => [['admin_fakultas'], 'admin'],
    'admin prodi' => [['admin_prodi'], 'admin'],
    'kaprodi yang juga dosen' => [['dosen', 'kaprodi'], 'pimpinan'],
    'dosen' => [['dosen', 'dosen_pa'], 'dosen'],
    'mahasiswa' => [['mahasiswa'], 'mahasiswa'],
    'super admin di tenant' => [['super_admin'], null],
    'tanpa panel' => [['user'], null],
]);

it('denies tenant panels to a user without a matching role and blocks inactive users', function () {
    app(TenantContext::class)->set(new Tenant(['slug' => 'ueu']));

    $mahasiswa = panelAccessUser(['mahasiswa']);

    expect(Gate::forUser($mahasiswa)->allows('access-panel', 'admin'))->toBeFalse()
        ->and(Gate::forUser($mahasiswa)->allows('access-panel', 'mahasiswa'))->toBeTrue();

    $mahasiswa->status = 'inactive';

    expect(Gate::forUser($mahasiswa)->allows('access-panel', 'mahasiswa'))->toBeFalse();

    app(TenantContext::class)->clear();
});

it('maps every registered panel role in AccessControl except portal-only roles', function () {
    expect(PanelAccess::unmappedRoles())->toBe(['alumni', 'user']);
});

it('allows each seeded actor role to access its assigned panel', function (string $role, string $panelId) {
    app(TenantContext::class)->set(new Tenant(['slug' => 'ueu']));

    $user = panelAccessUser([$role]);
    $panel = Filament::getPanel($panelId);

    expect($user->canAccessPanel($panel))->toBeTrue();

    app(TenantContext::class)->clear();
})->with([
    ['admin_universitas', 'admin'],
    ['admin_fakultas', 'admin'],
    ['admin_prodi', 'admin'],
    ['dosen', 'dosen'],
    ['dosen_pa', 'dosen'],
    ['dosen_pembimbing', 'dosen'],
    ['dosen_penguji', 'dosen'],
    ['mahasiswa', 'mahasiswa'],
    ['kaprodi', 'pimpinan'],
    ['dekan', 'pimpinan'],
    ['wd', 'pimpinan'],
    ['kbk', 'pimpinan'],
    ['lpm', 'pimpinan'],
    ['baak', 'pimpinan'],
    ['kepala_laboratorium', 'pimpinan'],
]);

it('allows one lecturer account to carry all lecturer access roles', function () {
    app(TenantContext::class)->set(new Tenant(['slug' => 'ueu']));

    $user = panelAccessUser(['dosen', 'dosen_pa', 'dosen_pembimbing', 'dosen_penguji']);
    $panel = Filament::getPanel('dosen');

    expect($user->canAccessPanel($panel))->toBeTrue();

    app(TenantContext::class)->clear();
});

it('allows the central seeded super admin only on the central panel', function () {
    app(TenantContext::class)->clear();

    $user = panelAccessUser(['super_admin']);
    $panel = Filament::getPanel('super-admin');

    expect($user->canAccessPanel($panel))->toBeTrue();
});

function panelAccessUser(array $roles): User
{
    return new class ($roles) extends User {
        private array $panelAccessRoles = [];

        public function __construct(array $roles = [])
        {
            $this->panelAccessRoles = $roles;

            parent::__construct([
                'email' => 'panel-access@example.test',
                'name' => 'Panel Access User',
                'status' => 'active',
            ]);
        }

        public function hasRole($roles, ?string $guard = null): bool
        {
            $roles = is_array($roles) ? $roles : [$roles];

            return filled(array_intersect($this->panelAccessRoles, $roles));
        }

        public function hasAnyRole(...$roles): bool
        {
            $roles = count($roles) === 1 && is_array($roles[0]) ? $roles[0] : $roles;

            return $this->hasRole($roles);
        }

        // Stub tanpa tabel permission: biarkan gate jatuh ke policy `access-panel`.
        public function checkPermissionTo($permission, $guardName = null): bool
        {
            return false;
        }
    };
}
