<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\Admin;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lists and revokes an admin's sessions stored by the database session driver.
 */
final class AdminSessionManager
{
    /**
     * @return Collection<int, array{id: string, ip_address: string|null, user_agent: string, last_active: Carbon, is_current: bool}>
     */
    public function forAdmin(Admin $admin, string $currentSessionId): Collection
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        return DB::table((string) config('session.table', 'sessions'))
            ->where('user_id', $admin->id)
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn (object $row): array => [
                'id' => (string) $row->id,
                'ip_address' => $row->ip_address !== null ? (string) $row->ip_address : null,
                'user_agent' => (string) ($row->user_agent ?? 'Unknown device'),
                'last_active' => Carbon::createFromTimestamp((int) $row->last_activity),
                'is_current' => hash_equals((string) $row->id, $currentSessionId),
            ])
            ->values();
    }

    /** Revoke one session that belongs to this admin (IDOR-safe). */
    public function revoke(Admin $admin, string $sessionId): bool
    {
        if (config('session.driver') !== 'database') {
            return false;
        }

        return DB::table((string) config('session.table', 'sessions'))
            ->where('user_id', $admin->id)
            ->where('id', $sessionId)
            ->delete() > 0;
    }

    /** Revoke every session of this admin except (optionally) the current one. */
    public function revokeOthers(Admin $admin, ?string $exceptSessionId = null): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        return DB::table((string) config('session.table', 'sessions'))
            ->where('user_id', $admin->id)
            ->when($exceptSessionId !== null, fn ($q) => $q->where('id', '!=', $exceptSessionId))
            ->delete();
    }
}
