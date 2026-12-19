<?php

namespace App\Actions;

use App\Models\Order;
use App\Notifications\Channels\MnotifyChannel;
use App\Notifications\OrderPlacedCustomerSmsNotification;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class LogOrderPlacedCustomerSms
{
    public function handle(Order $order): void
    {
        try {
            if (blank($order->customer_phone)) {
                Log::warning('orders.customer_payment_sms_logged', [
                    'order' => $order->uuid,
                    'reason' => 'missing_customer_phone',
                    'sent' => false,
                ]);

                return;
            }

            $phone = PhoneNumber::forSms($order->customer_phone);
            $notifiable = Notification::route(MnotifyChannel::class, $phone);
            $notification = new OrderPlacedCustomerSmsNotification($order);
            $message = $notification->toMnotify($notifiable);

            $notifiable->notifyNow($notification);

            Log::info('orders.customer_payment_sms_logged', [
                'order' => $order->uuid,
                'phone' => $phone,
                'body' => $message,
                'message_length' => strlen($message),
                'sent' => true,
            ]);
        } catch (Throwable $exception) {
            Log::error('orders.customer_payment_sms_log_failed', [
                'order' => $order->uuid,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
