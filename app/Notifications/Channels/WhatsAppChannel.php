<?php

namespace App\Notifications\Channels;

use App\Jobs\SendWhatsAppMessage;
use App\Services\WhatsAppGateway;
use Illuminate\Notifications\Notification;

/**
 * Kanal notifikasi "whatsapp". Notifikasi perlu method toWhatsApp($notifiable): ?string,
 * dan notifiable perlu routeNotificationForWhatsapp() (atau Notification::route('whatsapp', ...)).
 * Pesan diteruskan ke gateway sesaat setelah response dikirim ke browser (tanpa menunggu worker antrean).
 */
class WhatsAppChannel
{
    public function __construct(protected WhatsAppGateway $gateway) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $this->gateway->enabled() || ! method_exists($notification, 'toWhatsApp')) {
            return;
        }

        $to = $notifiable->routeNotificationFor('whatsapp', $notification);
        $message = $notification->toWhatsApp($notifiable);

        if (blank($to) || blank($message)) {
            return;
        }

        SendWhatsAppMessage::dispatchAfterResponse((string) $to, (string) $message);
    }
}
