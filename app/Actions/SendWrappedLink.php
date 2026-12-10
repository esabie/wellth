<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\WrappedLink;
use App\Notifications\Channels\MnotifyChannel;
use App\Notifications\WrappedLinkSmsNotification;
use App\Support\PhoneNumber;
use App\Support\YearInReview;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

class SendWrappedLink
{
    public function __construct(
        private EnsureWrappedLink $ensureLink,
        private YearInReview $review,
    ) {}

    public function handle(Order $order, ?int $year = null): WrappedLink
    {
        $year ??= (int) now()->year;

        if (blank($order->customer_phone)) {
            Log::warning("Skipped wrapped link for order {$order->uuid}: no customer phone number.");

            throw new InvalidArgumentException('This order has no customer phone number.');
        }

        if ($this->review->forPhone((string) $order->customer_phone, $year) === null) {
            Log::warning("Skipped wrapped link for order {$order->uuid}: no paid order in {$year}.");

            throw new InvalidArgumentException("There is no paid order for that number in {$year}.");
        }

        if (! filled(config('services.mnotify.api_key'))) {
            Log::warning("Skipped wrapped link for order {$order->uuid}: SMS is not configured.");

            throw new InvalidArgumentException('SMS is not configured, so the wrapped link could not be sent.');
        }

        $link = $this->ensureLink->handle((string) $order->customer_phone, $year);
        $wasPreviouslyInvited = $link->invited_at !== null;

        Notification::route(MnotifyChannel::class, PhoneNumber::forSms((string) $order->customer_phone))
            ->notify(new WrappedLinkSmsNotification($order, $link));

        $link->forceFill([
            'invited_at' => now(),
        ])->save();

        $phone = PhoneNumber::normalize((string) $order->customer_phone);
        $suffix = $wasPreviouslyInvited ? ' (resend)' : '';
        $name = trim((string) $order->customer_name);
        $who = $name !== '' ? $name : 'a customer';

        Log::info("Queued wrapped link SMS{$suffix} to {$who} ({$phone}): {$link->url()}");

        return $link->refresh();
    }
}
