<?php

namespace App\Actions;

use App\Notifications\BlockedIpAccessSmsNotification;
use App\Notifications\Channels\MnotifyChannel;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class AlertBlockedIpAccess
{
    public function handle(Request $request, string $ip): void
    {
        try {
            if (! filled(config('services.mnotify.api_key'))) {
                Log::warning('blocked_ip.alert_sms_skipped', [
                    'ip' => $ip,
                    'reason' => 'mnotify_not_configured',
                ]);

                return;
            }

            $phone = trim((string) config('shop.blocked_ip_alert_phone', ''));

            if ($phone === '') {
                Log::warning('blocked_ip.alert_sms_skipped', [
                    'ip' => $ip,
                    'reason' => 'alert_phone_not_configured',
                ]);

                return;
            }

            $cooldownMinutes = max(1, (int) config('shop.blocked_ip_alert_cooldown_minutes', 15));
            $cacheKey = 'blocked-ip-alert:'.$ip;

            if (! Cache::add($cacheKey, true, now()->addMinutes($cooldownMinutes))) {
                return;
            }

            $path = '/'.ltrim($request->path(), '/');

            try {
                Notification::route(MnotifyChannel::class, PhoneNumber::forSms($phone))
                    ->notify(new BlockedIpAccessSmsNotification($ip, $path));
            } catch (Throwable $exception) {
                Cache::forget($cacheKey);

                throw $exception;
            }

            Log::info('blocked_ip.alert_sms_queued', [
                'ip' => $ip,
                'path' => $path,
                'phone' => PhoneNumber::normalize($phone),
            ]);
        } catch (Throwable $exception) {
            Log::error('blocked_ip.alert_sms_failed', [
                'ip' => $ip,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
