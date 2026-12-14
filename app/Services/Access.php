<?php

namespace App\Services;

use App\Models\User;

final class Access
{
    public const ACTIONS = [
        'read',
        'master',
        'recipe',
        'plan',
        'opening',
        'receipt',
        'production',
        'dispatch',
        'adjustment',
        'debt',
    ];

    public static function primaryOwnerId(): ?int
    {
        $id = User::query()
            ->where('role', 'owner')
            ->where('is_active', true)
            ->min('id');

        return $id !== null ? (int) $id : null;
    }

    public static function isPrimaryOwner(User $user): bool
    {
        if (! $user->is_active || $user->role !== 'owner') {
            return false;
        }

        $primaryOwnerId = self::primaryOwnerId();

        return $primaryOwnerId !== null && (int) $user->id === $primaryOwnerId;
    }

    public static function allows(User $user, string $action): bool
    {
        return self::isPrimaryOwner($user) && in_array($action, self::ACTIONS, true);
    }

    public static function authorize(User $user, string $action): void
    {
        abort_unless(self::allows($user, $action), 403, 'Anda tidak memiliki izin untuk tindakan ini.');
    }
}
