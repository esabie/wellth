<?php

namespace App\Notifications;

use App\Notifications\Channels\MnotifyChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class BlockedIpAccessSmsNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $ip, public string $path) {}

    /**
     * @return array<int, class-string>
     */
    public function via(object $notifiable): array
    {
        return [MnotifyChannel::class];
    }

    public function toMnotify(object $notifiable): string
    {
        return 'Wellth blocked '.$this->ip.' from accessing '.$this->path.'.';
    }
}
