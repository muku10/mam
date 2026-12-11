<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Single entry point for security-relevant events. Every event is written
 * to the activity log (visible on the Audit Log page) and to the daily
 * "security" log channel. IP address and user agent are attached to every
 * activity globally in AppServiceProvider.
 */
final class AuditLogger
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(
        string $event,
        string $description,
        ?Admin $causer = null,
        ?Model $subject = null,
        array $properties = [],
        string $logName = 'security',
    ): void {
        $logger = activity($logName)->event($event)->withProperties($properties);

        $logger = $causer !== null ? $logger->causedBy($causer) : $logger->causedByAnonymous();

        if ($subject !== null) {
            $logger = $logger->performedOn($subject);
        }

        $logger->log($description);

        Log::channel('security')->info($event, array_merge($properties, [
            'admin_id' => $causer?->id,
            'subject' => $subject !== null ? $subject::class.'#'.$subject->getKey() : null,
            'ip' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 255),
        ]));
    }

    /**
     * Security-log-only event (no audit row), e.g. bot traffic on public forms.
     *
     * @param  array<string, mixed>  $context
     */
    public function warning(string $event, array $context = []): void
    {
        Log::channel('security')->warning($event, array_merge($context, [
            'ip' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 255),
        ]));
    }
}
