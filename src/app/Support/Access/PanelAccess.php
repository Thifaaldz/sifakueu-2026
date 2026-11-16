<?php

namespace App\Support\Access;

use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Filament\Facades\Filament;

/**
 * Satu sumber kebenaran pemetaan role → panel untuk sistem login bersama.
 *
 * Semua role login lewat satu halaman (panel gateway), lalu diarahkan ke panel
 * utama sesuai role. Urutan PANEL_ROLES menentukan prioritas panel utama untuk
 * akun yang memegang lebih dari satu role (mis. kaprodi + dosen → pimpinan).
 */
class PanelAccess
{
    public const CENTRAL_PANEL = 'super-admin';

    public const TENANT_GATEWAY_PANEL = 'admin';

    /**
     * @var array<string, array<int, string>>
     */
    public const PANEL_ROLES = [
        'super-admin' => ['super_admin'],
        'admin' => ['admin_universitas', 'admin_fakultas', 'admin_prodi'],
        'pimpinan' => ['kaprodi', 'dekan', 'wd', 'kbk', 'lpm', 'baak', 'kepala_laboratorium'],
        'dosen' => ['dosen', 'dosen_pembimbing', 'dosen_penguji', 'dosen_pa'],
        'mahasiswa' => ['mahasiswa'],
    ];

    public static function isCentral(): bool
    {
        return app(TenantContext::class)->get() === null;
    }

    /**
     * Panel yang menampilkan form login bersama pada host saat ini.
     */
    public static function gatewayPanelId(): string
    {
        return self::isCentral() ? self::CENTRAL_PANEL : self::TENANT_GATEWAY_PANEL;
    }

    public static function gatewayLoginUrl(): string
    {
        return Filament::getPanel(self::gatewayPanelId())->getLoginUrl();
    }

    /**
     * @return array<int, string>
     */
    public static function rolesFor(string $panelId): array
    {
        return self::PANEL_ROLES[$panelId] ?? [];
    }

    public static function canAccess(User $user, string $panelId): bool
    {
        if ($user->status !== 'active' || ! array_key_exists($panelId, self::PANEL_ROLES)) {
            return false;
        }

        // Panel platform hanya di domain pusat, panel universitas hanya di subdomain tenant.
        if (($panelId === self::CENTRAL_PANEL) !== self::isCentral()) {
            return false;
        }

        return $user->hasAnyRole(self::rolesFor($panelId));
    }

    /**
     * @return array<int, string>
     */
    public static function accessiblePanels(User $user): array
    {
        return collect(array_keys(self::PANEL_ROLES))
            ->filter(fn (string $panelId) => self::canAccess($user, $panelId))
            ->values()
            ->all();
    }

    public static function homePanelId(User $user): ?string
    {
        return self::accessiblePanels($user)[0] ?? null;
    }

    public static function homeUrl(User $user): ?string
    {
        $panelId = self::homePanelId($user);

        // Bukan Panel::getUrl(): itu menyusun navigasi dari panel yang sedang aktif.
        return $panelId ? url(Filament::getPanel($panelId)->getPath()) : null;
    }

    /**
     * Role terdaftar (AccessControl::ROLES) yang belum memiliki panel.
     *
     * @return array<int, string>
     */
    public static function unmappedRoles(): array
    {
        $mapped = collect(self::PANEL_ROLES)->flatten()->all();

        return array_values(array_diff(AccessControl::ROLES, $mapped));
    }
}
