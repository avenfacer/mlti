<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Notifikasi SIENTA dalam bentuk generik (kind/title/message/url) untuk lonceng header. */
class SientaNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected string $code,
        protected string $title,
        protected string $message,
        protected string $url,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if (extension_loaded('mbstring') && ! empty($notifiable->email)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title.' ('.$this->code.')')
            ->greeting('Halo '.$notifiable->name.',')
            ->line($this->message)
            ->action('Lihat di SIENTA', $this->url);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'sienta',
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'code' => $this->code,
            'created_at' => now()->toDateTimeString(),
        ];
    }
}
