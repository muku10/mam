<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\Admin;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

final class TwoFactorService
{
    public function __construct(private readonly Google2FA $engine) {}

    public function generateSecret(): string
    {
        return $this->engine->generateSecretKey(32);
    }

    /**
     * QR code as a data: URI so it can be rendered with an escaped <img>
     * (no raw HTML output, no inline SVG).
     */
    public function qrCodeDataUri(string $email, string $secret): string
    {
        $url = $this->engine->getQRCodeUrl((string) config('app.name'), $email, $secret);

        $svg = (new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd)))->writeString($url);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Verify a code against a secret during enrolment (no replay state yet).
     */
    public function verifySecret(string $secret, string $code): ?int
    {
        $result = $this->engine->verifyKeyNewer($secret, $this->normalize($code), 0, 1);

        return is_int($result) ? $result : null;
    }

    /**
     * Verify a TOTP code for an enrolled admin. Each time-step can be used
     * only once (replay protection).
     */
    public function verify(Admin $admin, string $code): bool
    {
        if ($admin->two_factor_secret === null) {
            return false;
        }

        $result = $this->engine->verifyKeyNewer(
            $admin->two_factor_secret,
            $this->normalize($code),
            $admin->two_factor_last_timestep ?? 0,
            1,
        );

        if (! is_int($result)) {
            return false;
        }

        $admin->forceFill(['two_factor_last_timestep' => $result])->save();

        return true;
    }

    /**
     * @return array{plain: list<string>, hashed: list<string>}
     */
    public function generateRecoveryCodes(): array
    {
        $plain = [];

        for ($i = 0; $i < (int) config('admin.recovery_codes', 8); $i++) {
            $plain[] = Str::lower(Str::random(5).'-'.Str::random(5));
        }

        return ['plain' => $plain, 'hashed' => array_map($this->hashRecoveryCode(...), $plain)];
    }

    /**
     * Consume a recovery code (single use). Comparison is timing-safe.
     */
    public function useRecoveryCode(Admin $admin, string $code): bool
    {
        $candidate = $this->hashRecoveryCode($code);
        $codes = $admin->two_factor_recovery_codes ?? [];
        $matched = null;

        foreach ($codes as $index => $stored) {
            if (hash_equals($stored, $candidate)) {
                $matched = $index;
            }
        }

        if ($matched === null) {
            return false;
        }

        unset($codes[$matched]);
        $admin->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

        return true;
    }

    public function hashRecoveryCode(string $code): string
    {
        return hash_hmac('sha256', Str::lower(trim($code)), (string) config('app.key'));
    }

    private function normalize(string $code): string
    {
        return (string) preg_replace('/\D/', '', $code);
    }
}
