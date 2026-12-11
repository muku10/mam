<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\Admin;
use App\Notifications\NewDeviceLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Recognises returning devices via a long-lived random cookie (stored hashed)
 * and emails the admin when a login happens from a new device.
 */
final class DeviceRecognizer
{
    public function handle(Admin $admin, Request $request): bool
    {
        $cookieName = (string) config('admin.device_cookie');
        $token = $request->cookie($cookieName);

        if (is_string($token) && $token !== '') {
            $device = $admin->devices()->where('token_hash', hash('sha256', $token))->first();

            if ($device !== null) {
                $device->forceFill(['last_used_at' => now(), 'ip_address' => $request->ip()])->save();

                return false;
            }
        }

        $token = Str::random(64);

        $admin->devices()->create([
            'token_hash' => hash('sha256', $token),
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
            'last_used_at' => now(),
        ]);

        Cookie::queue(Cookie::make(
            name: $cookieName,
            value: $token,
            minutes: 60 * 24 * 365,
            path: '/'.config('admin.path'),
            secure: (bool) config('session.secure'),
            httpOnly: true,
            sameSite: 'strict',
        ));

        $admin->notify(new NewDeviceLogin(
            ip: (string) $request->ip(),
            userAgent: Str::limit((string) $request->userAgent(), 200),
            at: now()->toDayDateTimeString(),
        ));

        return true;
    }
}
