<?php

namespace App\Http\Middleware;

use App\Support\Access\PanelAccess;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Gate;

/**
 * Autentikasi panel berbasis policy `access-panel`.
 *
 * Tamu diarahkan ke login bersama; user yang membuka panel di luar role-nya
 * diarahkan ke panel utama role-nya (bukan 403), atau 403 jika tidak punya panel.
 */
class AuthenticateRolePanel extends Authenticate
{
    protected function authenticate($request, array $guards): void
    {
        $guard = Filament::auth();

        if (! $guard->check()) {
            $this->unauthenticated($request, $guards);

            return; /** @phpstan-ignore-line */
        }

        $this->auth->shouldUse(Filament::getAuthGuard());

        $user = $guard->user();
        $panelId = Filament::getCurrentPanel()->getId();

        if (Gate::forUser($user)->allows('access-panel', $panelId)) {
            return;
        }

        $home = PanelAccess::homeUrl($user);

        abort_unless($home, 403, 'Akun Anda tidak memiliki role yang dapat mengakses panel SIFAK.');

        throw new HttpResponseException(redirect()->to($home));
    }

    protected function redirectTo($request): ?string
    {
        return PanelAccess::gatewayLoginUrl();
    }
}
