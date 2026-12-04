<?php

namespace App\Support;

use Filament\Facades\Filament;

/** Logged-in admins can see and send a form while it is still closed to the public. */
final class AdminPreview
{
    public static function active(Audience $definition, array $edition): bool
    {
        // A simulated moment (`preview_at`) shows the page exactly as the public would see it then, so the admin override stays off.
        if (($edition['asOf'] ?? null) !== null) {
            return false;
        }

        return ! $definition->isOpen($edition) && self::allowed();
    }

    public static function allowed(): bool
    {
        return auth()->user()?->canAccessPanel(Filament::getPanel('admin')) ?? false;
    }
}
