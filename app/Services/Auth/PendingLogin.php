<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\Admin;
use Illuminate\Contracts\Session\Session;

/**
 * Holds the state between a correct password and a completed second factor.
 * The admin is NOT authenticated while pending.
 */
final class PendingLogin
{
    private const KEY = 'admin.pending_login';

    public function __construct(private readonly Session $session) {}

    public function start(Admin $admin): void
    {
        $this->session->put(self::KEY, ['id' => $admin->id, 'at' => now()->getTimestamp()]);
    }

    public function admin(): ?Admin
    {
        $data = $this->session->get(self::KEY);

        if (! is_array($data) || ! isset($data['id'], $data['at'])) {
            return null;
        }

        if (now()->getTimestamp() - (int) $data['at'] > (int) config('admin.pending_login_ttl', 10) * 60) {
            $this->clear();

            return null;
        }

        $admin = Admin::query()->find((int) $data['id']);

        if ($admin === null || ! $admin->is_active || $admin->isLocked()) {
            $this->clear();

            return null;
        }

        return $admin;
    }

    public function clear(): void
    {
        $this->session->forget([self::KEY, 'admin.2fa_setup_secret']);
    }
}
