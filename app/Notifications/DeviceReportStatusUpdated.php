<?php

namespace App\Notifications;

use App\Models\Report;
use App\Notifications\Concerns\FormatsWhatsApp;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Kabar ke pelapor bahwa status laporan Perangkat TI-nya berubah (via WhatsApp).
 */
class DeviceReportStatusUpdated extends Notification
{
    use FormatsWhatsApp, Queueable;

    public const STATUS_LABELS = [
        'menunggu' => 'Menunggu',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];

    public function __construct(protected Report $report) {}

    public function via(object $notifiable): array
    {
        return ['whatsapp'];
    }

    public function toWhatsApp(object $notifiable): string
    {
        $this->report->loadMissing(['device.room', 'device.user', 'room', 'technician']);
        $status = self::STATUS_LABELS[$this->report->status] ?? ucfirst($this->report->status);

        return $this->whatsAppMessage(($this->report->status === 'selesai' ? '✅' : '📢').' *UPDATE LAPORAN PERANGKAT TI*', 'No. Tiket', $this->report->ticket_id, [
            'Perangkat' => NewDeviceReport::deviceLabel($this->report),
            'Lokasi' => NewDeviceReport::locationLabel($this->report),
            'Jenis' => ucfirst($this->report->issue_type),
            'Status' => '*'.$status.'*',
            'Teknisi' => $this->report->technician?->name,
            'Catatan' => $this->report->technician_notes,
        ], route('reports.history.show', $this->report->ticket_id));
    }
}
