<?php

namespace App\Notifications;

use App\Models\GeneralComplaint;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Kabar ke pelapor bahwa status pengaduan SIGAP-nya berubah (via WhatsApp).
 */
class SigapStatusUpdated extends Notification
{
    use Queueable;

    public function __construct(protected GeneralComplaint $complaint) {}

    public function via(object $notifiable): array
    {
        return ['whatsapp'];
    }

    public function toWhatsApp(object $notifiable): string
    {
        $lines = [
            ($this->complaint->status === 'selesai' ? '✅' : '📢').' *UPDATE PENGADUAN SIGAP*',
            '',
            '*No. Tiket* : *'.$this->complaint->ticket_id.'*',
            '',
            '*Lokasi* : '.$this->complaint->locationLabel(),
            '*Jenis* : '.$this->complaint->category,
            '*Status* : *'.$this->complaint->statusLabel().'*',
        ];

        if (filled($this->complaint->admin_notes)) {
            $lines[] = '*Catatan* : '.$this->complaint->admin_notes;
        }

        $lines[] = '';
        $lines[] = '*Link Detail* : '.route('general.sigap.history.show', $this->complaint);

        return implode("\n", $lines);
    }
}
