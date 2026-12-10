<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Booking;
use App\Models\Condition;
use App\Models\Device;
use App\Models\MeetingRoom;
use App\Models\Report;
use App\Models\Room;
use App\Models\Source;
use App\Models\StatusBmn;
use App\Models\Team;
use App\Models\Type;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Notifikasi WhatsApp untuk Perangkat TI, Zoom, dan Ruang Jambi.
 */
class WhatsAppIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const GROUP = '120363000000000000@g.us';

    protected User $pegawai;

    protected User $jarkom;

    protected User $umum;

    protected Device $device;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-25 08:00:00');
        Storage::fake('local');

        config([
            'services.whatsapp.enabled' => true,
            'services.whatsapp.url' => 'http://wa-gateway.test',
            'services.whatsapp.token' => 'rahasia',
            'services.whatsapp.sigap_group' => null,
            'services.whatsapp.jarkom_group' => null,
            'services.whatsapp.ruang_jambi_group' => null,
            'mail.default' => 'array',
        ]);

        Team::create(['id' => 1, 'fungsi' => 'Umum']);
        Room::create(['id' => 1, 'ruang' => 'Ruang Aula']);
        Type::create(['id' => 1, 'jenis' => 'PC']);
        Source::create(['id' => 1, 'asal' => 'Pusat']);
        StatusBmn::create(['id' => 1, 'status' => 'Aktif']);
        Condition::create(['id' => 1, 'kondisi' => 'Baik']);
        MeetingRoom::create(['room_id' => 1, 'capacity' => 30, 'location' => 'Lantai 1', 'active' => true]);

        $this->pegawai = User::create([
            'nip_lama' => 340011248, 'name' => 'Pegawai Biasa', 'email' => 'pegawai@example.com',
            'fungsi' => 1, 'id_ruang' => 1, 'no_wa' => '6281111111111',
        ]);
        $this->jarkom = User::create([
            'nip_lama' => 340011249, 'name' => 'Petugas Jarkom', 'email' => 'jarkom@example.com',
            'fungsi' => 1, 'id_ruang' => 1, 'is_jarkom' => 1, 'no_wa' => '6282222222222',
        ]);
        $this->umum = User::create([
            'nip_lama' => 340011250, 'name' => 'Petugas Umum', 'email' => 'umum@example.com',
            'fungsi' => 1, 'id_ruang' => 1, 'is_umum' => 1, 'no_wa' => '6283333333333',
        ]);

        $this->device = Device::create([
            'id' => '3100102001-99', 'id_type' => 1, 'id_source' => 1, 'id_status_bmn' => 1,
            'id_condition' => 1, 'brand' => 'Dell', 'series' => 'OptiPlex', 'id_user' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @return list<string> */
    private function recipients(): array
    {
        return Bus::dispatchedAfterResponse(SendWhatsAppMessage::class)->map(fn ($job) => $job->to)->sort()->values()->all();
    }

    private function messageTo(string $to): string
    {
        $job = Bus::dispatchedAfterResponse(SendWhatsAppMessage::class, fn ($job) => $job->to === $to)->first();
        $this->assertNotNull($job, "Tidak ada pesan WA ke {$to}.");

        return $job->message;
    }

    // --- Perangkat TI -------------------------------------------------------

    private function submitReport(): Report
    {
        $this->actingAs($this->pegawai)->post(route('report.store'), [
            'device_id' => $this->device->id,
            'issue_type' => 'hardware',
            'description' => 'Monitor tidak menyala.',
        ])->assertRedirect();

        return Report::firstOrFail();
    }

    public function test_new_device_report_sends_whatsapp_to_each_jarkom_user(): void
    {
        Bus::fake([SendWhatsAppMessage::class]);

        $report = $this->submitReport();

        $this->assertSame(['6282222222222'], $this->recipients());
        $message = $this->messageTo('6282222222222');
        $this->assertStringStartsWith("🚨 *LAPORAN PERANGKAT TI BARU*\n\n*No. Tiket* : *{$report->ticket_id}*\n\n*Pelapor* : Pegawai Biasa\n", $message);
        $this->assertStringContainsString('*Perangkat* : Dell OptiPlex (3100102001-99)', $message);
        $this->assertStringContainsString('*Lokasi* : Ruang Aula', $message);
        $this->assertStringContainsString("\n\n*Link Detail* : ".route('admin.reports.show', $report->ticket_id), $message);
    }

    public function test_new_device_report_sends_only_to_jarkom_group_when_configured(): void
    {
        config(['services.whatsapp.jarkom_group' => self::GROUP]);
        Bus::fake([SendWhatsAppMessage::class]);

        $this->submitReport();

        $this->assertSame([self::GROUP], $this->recipients());
    }

    public function test_device_report_status_change_notifies_reporter(): void
    {
        $report = Report::create([
            'device_id' => $this->device->id, 'id_ruang' => 1, 'reported_by' => $this->pegawai->nip_lama,
            'issue_type' => 'hardware', 'description' => 'Monitor mati', 'status' => 'menunggu',
        ]);
        Bus::fake([SendWhatsAppMessage::class]);

        $this->actingAs($this->jarkom)->patch(route('admin.reports.update', $report->ticket_id), [
            'status' => 'diproses',
            'technician_notes' => 'Kabel VGA diganti.',
        ])->assertRedirect();

        $this->assertSame(['6281111111111'], $this->recipients());
        $message = $this->messageTo('6281111111111');
        $this->assertStringStartsWith("📢 *UPDATE LAPORAN PERANGKAT TI*\n\n*No. Tiket* : *{$report->ticket_id}*\n", $message);
        $this->assertStringContainsString('*Status* : *Diproses*', $message);
        $this->assertStringContainsString('*Teknisi* : Petugas Jarkom', $message);
        $this->assertStringContainsString('*Catatan* : Kabel VGA diganti.', $message);
        $this->assertStringContainsString(route('reports.history.show', $report->ticket_id), $message);

        // Status sama → tidak ada pesan baru.
        $this->actingAs($this->jarkom)->patch(route('admin.reports.update', $report->ticket_id), ['status' => 'diproses']);
        $this->assertCount(1, $this->recipients());

        // Status selesai → ikon ✅.
        $this->actingAs($this->jarkom)->patch(route('admin.reports.update', $report->ticket_id), ['status' => 'selesai']);
        $this->assertCount(2, $this->recipients());
        $this->assertStringStartsWith('✅ *UPDATE LAPORAN PERANGKAT TI*', Bus::dispatchedAfterResponse(SendWhatsAppMessage::class)->last()->message);
    }

    // --- Zoom ---------------------------------------------------------------

    private function zoomBooking(User $requester, string $start = '2026-11-26 09:00:00', string $end = '2026-11-26 11:00:00'): Booking
    {
        return Booking::create([
            'type' => 'zoom', 'requested_by' => $requester->nip_lama, 'title' => 'Webinar Statistik',
            'purpose' => '-', 'participants' => 100, 'status' => Booking::MENUNGGU,
            'starts_at' => $start, 'ends_at' => $end,
        ]);
    }

    public function test_new_zoom_booking_notifies_jarkom_users_or_group(): void
    {
        Bus::fake([SendWhatsAppMessage::class]);

        $this->actingAs($this->pegawai)->post(route('general.booking.store', 'zoom'), [
            'title' => 'Webinar Statistik',
            'starts_at' => '2026-11-26 09:00', 'ends_at' => '2026-11-26 11:00',
            'participants' => 100, 'live_streaming' => 1,
        ])->assertRedirect();

        $booking = Booking::where('type', 'zoom')->firstOrFail();
        $this->assertSame(['6282222222222'], $this->recipients());
        $message = $this->messageTo('6282222222222');
        $this->assertStringStartsWith("📝 *PENGAJUAN ZOOM BARU*\n\n*No. Pengajuan* : *{$booking->booking_code}*\n\n*Pemohon* : Pegawai Biasa\n", $message);
        $this->assertStringContainsString('*Waktu* : Kamis, 26 November 2026, 09:00–11:00 WIB', $message);
        $this->assertStringContainsString('*Live Streaming* : Ya', $message);
        $this->assertStringContainsString(route('admin.zoom-reports.show', $booking), $message);

        config(['services.whatsapp.jarkom_group' => self::GROUP]);
        Bus::fake([SendWhatsAppMessage::class]);
        $this->actingAs($this->pegawai)->post(route('general.booking.store', 'zoom'), [
            'title' => 'Rapat Daring', 'starts_at' => '2026-11-27 09:00', 'ends_at' => '2026-11-27 10:00', 'participants' => 5,
        ])->assertRedirect();
        $this->assertSame([self::GROUP], $this->recipients());
    }

    public function test_zoom_approval_notifies_requester_and_auto_rejected_requesters(): void
    {
        $booking = $this->zoomBooking($this->pegawai);
        $overlap = $this->zoomBooking($this->umum, '2026-11-26 10:00:00', '2026-11-26 12:00:00');
        Bus::fake([SendWhatsAppMessage::class]);

        $this->actingAs($this->jarkom)->patch(route('admin.zoom-reports.update', $booking), [
            'status' => 'disetujui', 'id_zoom_room' => 1,
        ])->assertRedirect();

        $this->assertSame(['6281111111111', '6283333333333'], $this->recipients());
        $approved = $this->messageTo('6281111111111');
        $this->assertStringStartsWith("📢 *UPDATE PENGAJUAN ZOOM*\n\n*No. Pengajuan* : *{$booking->booking_code}*\n", $approved);
        $this->assertStringContainsString('*Status* : *Disetujui*', $approved);
        $this->assertStringContainsString('*Ruang Zoom* : Ruang Zoom 1', $approved);

        $rejected = $this->messageTo('6283333333333');
        $this->assertStringContainsString("*No. Pengajuan* : *{$overlap->booking_code}*", $rejected);
        $this->assertStringContainsString('*Status* : *Ditolak*', $rejected);
        $this->assertStringContainsString('*Catatan* : Ditolak otomatis', $rejected);
        $this->assertStringNotContainsString('*Ruang Zoom*', $rejected);
    }

    // --- Ruang Jambi --------------------------------------------------------

    private function submitRoomBooking(): Booking
    {
        $this->actingAs($this->pegawai)->post(route('ruang.store'), [
            'title' => 'Rapat Koordinasi Internal', 'pic' => 'Pegawai Biasa',
            'date' => '2026-11-26', 'start' => '09:00', 'end' => '11:00',
            'participants' => 10, 'room_id' => 1, 'layout' => 'classroom', 'officials_count' => 2,
            'pic_choice' => 'Ketua Tim Kerja Statistik Harga', 'committee' => 'rapat',
            'memo' => UploadedFile::fake()->create('nota-dinas.pdf', 120, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        return Booking::where('type', 'room')->firstOrFail();
    }

    public function test_new_room_booking_notifies_each_reviewer(): void
    {
        Bus::fake([SendWhatsAppMessage::class]);

        $booking = $this->submitRoomBooking();

        $this->assertSame(['6282222222222', '6283333333333'], $this->recipients());
        $message = $this->messageTo('6283333333333');
        $this->assertStringStartsWith("📝 *PENGAJUAN RUANG JAMBI BARU*\n\n*No. Pengajuan* : *{$booking->booking_code}*\n\n*Pemohon* : Pegawai Biasa\n", $message);
        $this->assertStringContainsString('*Ruang* : Ruang Aula', $message);
        $this->assertStringContainsString('*Status* : *Menunggu*', $message);
        $this->assertStringContainsString(route('umum.ruang.show', $booking), $message);
    }

    public function test_new_room_booking_sends_only_to_group_when_configured(): void
    {
        config(['services.whatsapp.ruang_jambi_group' => self::GROUP]);
        Bus::fake([SendWhatsAppMessage::class]);

        $this->submitRoomBooking();

        $this->assertSame([self::GROUP], $this->recipients());
    }

    public function test_room_booking_decision_notifies_requester_with_note(): void
    {
        config(['services.whatsapp.ruang_jambi_group' => self::GROUP]);
        $booking = Booking::create([
            'type' => 'room', 'requested_by' => $this->pegawai->nip_lama, 'room_id' => 1, 'title' => 'Rapat Pimpinan',
            'purpose' => '-', 'participants' => 10, 'status' => Booking::MENUNGGU,
            'starts_at' => '2026-11-26 10:00:00', 'ends_at' => '2026-11-26 12:00:00',
        ]);
        Bus::fake([SendWhatsAppMessage::class]);

        $this->actingAs($this->umum)->post(route('umum.ruang.reject', $booking), ['note' => 'Ruang dipakai pimpinan.'])
            ->assertSessionHasNoErrors();

        // Pemohon tetap dikirimi pesan pribadi walau grup peninjau diatur.
        $this->assertSame(['6281111111111'], $this->recipients());
        $message = $this->messageTo('6281111111111');
        $this->assertStringStartsWith("📢 *PENGAJUAN RUANG JAMBI DITOLAK*\n\n*No. Pengajuan* : *{$booking->booking_code}*\n\n*Kegiatan* : Rapat Pimpinan\n", $message);
        $this->assertStringContainsString('*Status* : *Ditolak*', $message);
        $this->assertStringContainsString('*Catatan* : Ruang dipakai pimpinan.', $message);
        $this->assertStringContainsString(route('ruang.show', $booking), $message);
    }
}
