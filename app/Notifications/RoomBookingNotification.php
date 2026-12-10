<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Notifications\Concerns\FormatsWhatsApp;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi alur Ruang Jambi. Data `database` memakai bentuk generik
 * (kind/title/message/url) agar dapat dirender di lonceng header.
 * Kabar untuk peninjau ($toReviewers) dikirim lewat WA ke grup WA_RUANG_JAMBI_GROUP
 * bila diatur (Notification::route), selain itu ke tiap peninjau.
 */
class RoomBookingNotification extends Notification
{
    use FormatsWhatsApp, Queueable;

    public function __construct(
        protected Booking $booking,
        protected string $title,
        protected string $message,
        protected string $url,
        protected ?string $note = null,
        protected bool $toReviewers = false,
    ) {}

    public function via(object $notifiable): array
    {
        if ($notifiable instanceof AnonymousNotifiable) {
            return ['whatsapp'];
        }

        $channels = ['database'];
        if (extension_loaded('mbstring') && ! empty($notifiable->email)) {
            $channels[] = 'mail';
        }

        // Bila grup WA peninjau diatur, WA untuk peninjau hanya dikirim ke grup.
        if (! $this->toReviewers || blank(config('services.whatsapp.ruang_jambi_group'))) {
            $channels[] = 'whatsapp';
        }

        return $channels;
    }

    public function toWhatsApp(object $notifiable): string
    {
        $this->booking->loadMissing(['room', 'requester']);
        $icon = match ($this->booking->status) {
            Booking::MENUNGGU => '📝',
            Booking::SELESAI => '✅',
            default => '📢',
        };

        return $this->whatsAppMessage($icon.' *'.mb_strtoupper($this->title).'*', 'No. Pengajuan', $this->booking->booking_code, [
            'Pemohon' => $this->toReviewers ? ($this->booking->requester->name ?? 'N/A') : null,
            'Kegiatan' => $this->booking->title,
            'Ruang' => $this->booking->room->ruang ?? 'Ruang rapat',
            'Waktu' => $this->whatsAppSchedule($this->booking->starts_at, $this->booking->ends_at),
            'Peserta' => $this->toReviewers ? $this->booking->participants.' orang' : null,
            'Status' => '*'.$this->booking->statusLabel().'*',
            'Catatan' => $this->note,
        ], $this->url);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title.' ('.$this->booking->booking_code.')')
            ->greeting('Halo '.$notifiable->name.',')
            ->line($this->message)
            ->action('Lihat Pengajuan', $this->url);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'room_booking',
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'booking_code' => $this->booking->booking_code,
            'status' => $this->booking->status,
            'created_at' => now()->toDateTimeString(),
        ];
    }
}
