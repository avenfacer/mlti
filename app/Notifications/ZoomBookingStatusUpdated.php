<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Notifications\Concerns\FormatsWhatsApp;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Kabar ke pemohon bahwa status pengajuan Zoom-nya berubah (via WhatsApp).
 */
class ZoomBookingStatusUpdated extends Notification
{
    use FormatsWhatsApp, Queueable;

    public function __construct(protected Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['whatsapp'];
    }

    public function toWhatsApp(object $notifiable): string
    {
        $this->booking->loadMissing('zoomRoom');
        $approved = $this->booking->status === Booking::DISETUJUI;

        return $this->whatsAppMessage('📢 *UPDATE PENGAJUAN ZOOM*', 'No. Pengajuan', $this->booking->booking_code, [
            'Kegiatan' => $this->booking->title,
            'Waktu' => $this->whatsAppSchedule($this->booking->starts_at, $this->booking->ends_at),
            'Status' => '*'.$this->booking->statusLabel().'*',
            'Ruang Zoom' => $approved ? $this->booking->zoomRoom?->zoom_room : null,
            'Catatan' => $this->booking->admin_notes,
        ], route('general.booking.history', 'zoom'));
    }
}
