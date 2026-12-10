<?php

namespace App\Notifications;

use App\Enums\SmsTemplate;
use App\Models\Order;
use App\Models\WrappedLink;
use App\Notifications\Channels\MnotifyChannel;
use App\Support\SmsTemplates;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class WrappedLinkSmsNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order, public WrappedLink $link)
    {
        $this->afterCommit();
    }

    /**
     * @return array<int, class-string>
     */
    public function via(object $notifiable): array
    {
        return [MnotifyChannel::class];
    }

    public function toMnotify(object $notifiable): string
    {
        $firstName = str($this->order->customer_name)->trim()->before(' ')->toString() ?: 'there';

        return app(SmsTemplates::class)->render(SmsTemplate::WrappedLink, [
            'first_name' => $firstName,
            'year' => (string) $this->link->year,
            'wrapped_url' => $this->link->url(),
        ]);
    }
}
