<?php

namespace App\Notifications;

use App\Models\Report;
use App\Notifications\Concerns\FormatsWhatsApp;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewDeviceReport extends Notification
{
    use FormatsWhatsApp, Queueable;

    protected $report;

    public function __construct(Report $report)
    {
        $this->report = $report;
    }

    public function via(object $notifiable): array
    {
        // Dikirim ke grup WA Tim Jarkom lewat Notification::route('whatsapp', ...).
        if ($notifiable instanceof AnonymousNotifiable) {
            return ['whatsapp'];
        }

        $channels = ['database'];
        if (extension_loaded('mbstring')) {
            $channels[] = 'mail';
        }

        // Bila grup WA Tim Jarkom diatur, WA hanya dikirim ke grup (bukan per petugas).
        if (blank(config('services.whatsapp.jarkom_group'))) {
            $channels[] = 'whatsapp';
        }

        return $channels;
    }

    public function toWhatsApp(object $notifiable): string
    {
        $this->report->loadMissing(['device.room', 'device.user', 'room', 'reporter']);

        return $this->whatsAppMessage('🚨 *LAPORAN PERANGKAT TI BARU*', 'No. Tiket', $this->report->ticket_id, [
            'Pelapor' => $this->report->reporter->name ?? 'N/A',
            'Perangkat' => self::deviceLabel($this->report),
            'Lokasi' => self::locationLabel($this->report),
            'Jenis' => ucfirst($this->report->issue_type),
            'Deskripsi' => $this->report->description,
        ], route('admin.reports.show', $this->report->ticket_id));
    }

    /** "Dell OptiPlex (3100102001-99)", atau "-" untuk laporan jaringan tanpa perangkat. */
    public static function deviceLabel(Report $report): string
    {
        $device = $report->device;
        if (! $device) {
            return '-';
        }

        $name = trim(($device->brand ?? '').' '.($device->series ?? ''));

        return ($name !== '' ? $name.' ' : '').'('.$device->id.')';
    }

    public static function locationLabel(Report $report): string
    {
        if ($report->room) {
            return $report->room->ruang;
        }

        $device = $report->device;
        if ($device?->room) {
            return $device->room->ruang;
        }
        if ($device?->user) {
            return 'Perangkat milik '.$device->user->name;
        }

        return '-';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $device = $this->report->device;
        $reporter = $this->report->reporter;

        return (new MailMessage)
            ->subject('Laporan Kerusakan Perangkat Baru: ' . ($device ? $device->series : 'Perangkat'))
            ->greeting('Halo Tim Jarkom,')
            ->line('Ada laporan kerusakan perangkat baru yang memerlukan tindakan Anda.')
            ->line('**Detail Laporan:**')
            ->line('- **Perangkat:** ' . ($device ? $device->series : 'N/A') . ' (' . $this->report->device_id . ')')
            ->line('- **Jenis Kendala:** ' . strtoupper($this->report->issue_type))
            ->line('- **Deskripsi:** ' . $this->report->description)
            ->line('- **Pelapor:** ' . ($reporter ? $reporter->name : 'N/A') . ' (' . $this->report->reported_by . ')')
            ->action('Lihat Daftar Laporan', route('admin.reports.index'))
            ->line('Terima kasih telah menjaga kelancaran operasional IT!');
    }

    public function toArray(object $notifiable): array
    {
        $device = $this->report->device;
        $reporter = $this->report->reporter;

        return [
            'report_id' => $this->report->ticket_id,
            'device_id' => $this->report->device_id,
            'device_series' => $device ? $device->series : 'N/A',
            'issue_type' => $this->report->issue_type,
            'description' => $this->report->description,
            'reporter_name' => $reporter ? $reporter->name : 'N/A',
            'reported_at' => $this->report->created_at->toDateTimeString(),
        ];
    }
}
