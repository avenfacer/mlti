<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Notifications\Concerns\FormatsWhatsApp;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Kabar pengajuan Zoom baru ke Tim Jarkom (via WhatsApp): ke grup WA_JARKOM_GROUP
 * bila diatur, selain itu ke tiap petugas jarkom.
 */
class NewZoomBooking extends Notification
{
    use FormatsWhatsApp, Queueable;

    public function __construct(protected Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['whatsapp'];
    }

    public function toWhatsApp(object $notifiable): string
    {
        $this->booking->loadMissing('requester');

        return $this->whatsAppMessage('📝 *PENGAJUAN ZOOM BARU*', 'No. Pengajuan', $this->booking->booking_code, [
            'Pemohon' => $this->booking->requester->name ?? 'N/A',
            'Kegiatan' => $this->booking->title,
            'Waktu' => $this->whatsAppSchedule($this->booking->starts_at, $this->booking->ends_at),
            'Peserta' => $this->booking->participants.' orang',
            'Live Streaming' => $this->booking->live_streaming ? 'Ya' : 'Tidak',
        ], route('admin.zoom-reports.show', $this->booking));
    }
}
