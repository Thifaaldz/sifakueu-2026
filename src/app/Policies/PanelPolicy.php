<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Access\PanelAccess;

/**
 * Policy akses panel Filament. Dipakai lewat gate `access-panel`:
 * Gate::forUser($user)->allows('access-panel', 'dosen').
 */
class PanelPolicy
{
    public function access(User $user, string $panelId): bool
    {
        return PanelAccess::canAccess($user, $panelId);
    }
}
