<?php

namespace App\Filament\Pages\Auth;

use App\Support\Access\PanelAccess;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman login bersama untuk semua role.
 *
 * Login panel selain gateway (dosen, mahasiswa, pimpinan) diarahkan ke sini, lalu
 * setelah berhasil user diarahkan ke panel sesuai role (policy `access-panel`).
 */
class Login extends BaseLogin
{
    public function mount(): void
    {
        if (Filament::getCurrentPanel()?->getId() !== PanelAccess::gatewayPanelId()) {
            $this->redirect(PanelAccess::gatewayLoginUrl());

            return;
        }

        if ($user = Filament::auth()->user()) {
            $this->redirect($this->redirectUrlFor($user) ?? PanelAccess::gatewayLoginUrl());

            return;
        }

        $this->form->fill();
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();

        if (! Filament::auth()->attempt($this->getCredentialsFromFormData($data), $data['remember'] ?? false)) {
            $this->throwFailureValidationException();
        }

        $url = $this->redirectUrlFor(Filament::auth()->user());

        if (! $url) {
            Filament::auth()->logout();

            $this->throwFailureValidationException();
        }

        session()->regenerate();

        $this->redirect($url);

        return null;
    }

    /**
     * URL tujuan: halaman yang semula diminta jika role mengizinkan, selain itu panel utama role.
     */
    protected function redirectUrlFor($user): ?string
    {
        $home = PanelAccess::homeUrl($user);

        if (! $home) {
            return null;
        }

        $intended = session()->pull('url.intended');
        $intendedPanel = $intended ? $this->panelIdForUrl($intended) : null;

        if ($intendedPanel && Gate::forUser($user)->allows('access-panel', $intendedPanel)) {
            return $intended;
        }

        return $home;
    }

    protected function panelIdForUrl(string $url): ?string
    {
        $path = '/' . ltrim((string) parse_url($url, PHP_URL_PATH), '/');

        foreach (array_keys(PanelAccess::PANEL_ROLES) as $panelId) {
            $panelPath = '/' . trim(Filament::getPanel($panelId)->getPath(), '/');

            if ($path === $panelPath || str_starts_with($path, $panelPath . '/')) {
                // Panel super-admin dan admin sama-sama di /admin; host yang menentukan.
                return $panelId === PanelAccess::TENANT_GATEWAY_PANEL || $panelId === PanelAccess::CENTRAL_PANEL
                    ? PanelAccess::gatewayPanelId()
                    : $panelId;
            }
        }

        return null;
    }

    public function getHeading(): string | Htmlable
    {
        return 'Masuk ke SIFAK';
    }

    public function getSubheading(): string | Htmlable | null
    {
        return PanelAccess::isCentral()
            ? 'Login platform Super Admin'
            : 'Satu akun untuk semua peran: admin, pimpinan, dosen, dan mahasiswa';
    }
}
