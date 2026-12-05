<?php

namespace App\Services;

use App\Models\User;

final class Access
{
    public const STAFF_ROLES = ['operator', 'inventory', 'production'];

    public static function allows(User $user, string $action): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->role === 'owner') {
            return in_array($action, ['read', 'master', 'recipe', 'plan', 'opening', 'receipt', 'production', 'dispatch', 'adjustment', 'debt'], true);
        }

        if (! in_array($user->role, self::STAFF_ROLES, true)) {
            return false;
        }

        return match ($action) {
            'read', 'master', 'recipe', 'plan', 'opening', 'receipt', 'production', 'dispatch' => true,
            'adjustment' => $user->can_adjust,
            default => false,
        };
    }

    public static function authorize(User $user, string $action): void
    {
        abort_unless(self::allows($user, $action), 403, 'Anda tidak memiliki izin untuk tindakan ini.');
    }
}
