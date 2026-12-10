<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppMessage;
use App\Models\GeneralComplaint;
use App\Models\Room;
use App\Models\Team;
use App\Models\User;
use App\Notifications\SigapStatusUpdated;
use App\Services\WhatsAppGateway;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SigapWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    protected User $pegawai;

    protected User $umum;

    protected User $umumTanpaWa;

    protected Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.whatsapp.enabled' => true,
            'services.whatsapp.url' => 'http://wa-gateway.test',
            'services.whatsapp.token' => 'rahasia',
            'services.whatsapp.sigap_group' => null,
            'mail.default' => 'array',
        ]);

        Team::create(['id' => 1, 'fungsi' => 'Umum']);
        $this->room = Room::create(['id' => 4, 'ruang' => 'Ruang Rapat']);

        $this->pegawai = User::create([
            'nip_lama' => 340011248, 'name' => 'Pegawai Biasa', 'email' => 'pegawai@example.com',
            'fungsi' => 1, 'id_ruang' => 4, 'no_wa' => '6281111111111',
        ]);
        $this->umum = User::create([
            'nip_lama' => 340011249, 'name' => 'Petugas Umum', 'email' => 'umum@example.com',
            'fungsi' => 1, 'id_ruang' => 4, 'is_umum' => 1, 'no_wa' => '6282222222222',
        ]);
        $this->umumTanpaWa = User::create([
            'nip_lama' => 340011250, 'name' => 'Petugas Umum 2', 'email' => 'umum2@example.com',
            'fungsi' => 1, 'id_ruang' => 4, 'is_umum' => 1,
        ]);
    }

    private function submitComplaint(): void
    {
        $this->actingAs($this->pegawai)->post(route('general.sigap.store'), [
            'room_id' => $this->room->id,
            'category' => 'AC rusak',
            'description' => 'AC bocor dan meneteskan air',
        ])->assertRedirect();
    }

    private function makeComplaint(): GeneralComplaint
    {
        return GeneralComplaint::create([
            'reported_by' => $this->pegawai->nip_lama,
            'room_id' => $this->room->id,
            'category' => 'AC rusak',
            'description' => 'AC tidak dingin sama sekali',
        ]);
    }

    public function test_phone_number_normalization(): void
    {
        $this->assertSame('6281234567890', PhoneNumber::normalize('081234567890'));
        $this->assertSame('6281234567890', PhoneNumber::normalize('+62 812-3456-7890'));
        $this->assertSame('6281234567890', PhoneNumber::normalize('6281234567890'));
        $this->assertSame('6281234567890', PhoneNumber::normalize('81234567890'));
        $this->assertNull(PhoneNumber::normalize(''));
        $this->assertNull(PhoneNumber::normalize('12345'));
    }

    public function test_new_complaint_sends_whatsapp_to_each_umum_user_with_number(): void
    {
        Bus::fake([SendWhatsAppMessage::class]);

        $this->submitComplaint();

        Bus::assertDispatchedAfterResponseTimes(SendWhatsAppMessage::class, 1);
        Bus::assertDispatchedAfterResponse(SendWhatsAppMessage::class, fn ($job) => $job->to === '6282222222222'
            && str_contains($job->message, GeneralComplaint::firstOrFail()->ticket_id));
    }

    public function test_new_complaint_sends_only_to_group_when_configured(): void
    {
        config(['services.whatsapp.sigap_group' => '120363000000000000@g.us']);
        Bus::fake([SendWhatsAppMessage::class]);

        $this->submitComplaint();

        Bus::assertDispatchedAfterResponseTimes(SendWhatsAppMessage::class, 1);
        Bus::assertDispatchedAfterResponse(SendWhatsAppMessage::class, fn ($job) => $job->to === '120363000000000000@g.us');
    }

    public function test_status_change_notifies_reporter(): void
    {
        Bus::fake([SendWhatsAppMessage::class]);
        $complaint = $this->makeComplaint();

        $this->actingAs($this->umum)->patch(route('umum.complaints.update', $complaint), [
            'status' => 'diproses',
            'admin_notes' => 'Teknisi dijadwalkan besok.',
        ])->assertRedirect();

        Bus::assertDispatchedAfterResponse(SendWhatsAppMessage::class, fn ($job) => $job->to === '6281111111111'
            && str_contains($job->message, $complaint->ticket_id)
            && str_contains($job->message, 'Diproses')
            && str_contains($job->message, 'Teknisi dijadwalkan besok.'));
    }

    public function test_unchanged_status_does_not_notify_reporter(): void
    {
        Bus::fake([SendWhatsAppMessage::class]);
        $complaint = $this->makeComplaint();

        $this->actingAs($this->umum)->patch(route('umum.complaints.update', $complaint), [
            'status' => 'menunggu',
            'admin_notes' => 'Catatan saja.',
        ])->assertRedirect();

        Bus::assertNotDispatchedAfterResponse(SendWhatsAppMessage::class);
        Bus::assertNotDispatched(SendWhatsAppMessage::class);
    }

    public function test_nothing_is_sent_when_whatsapp_disabled(): void
    {
        config(['services.whatsapp.enabled' => false]);
        Bus::fake([SendWhatsAppMessage::class]);

        $this->submitComplaint();
        $complaint = GeneralComplaint::firstOrFail();
        $this->actingAs($this->umum)->patch(route('umum.complaints.update', $complaint), ['status' => 'selesai']);

        Bus::assertNotDispatchedAfterResponse(SendWhatsAppMessage::class);
        Bus::assertNotDispatched(SendWhatsAppMessage::class);
    }

    public function test_job_posts_message_to_gateway(): void
    {
        Http::fake(['wa-gateway.test/*' => Http::response(['ok' => true])]);

        (new SendWhatsAppMessage('6281111111111', 'Halo'))->handle(app(WhatsAppGateway::class));

        Http::assertSent(fn (HttpRequest $request) => $request->url() === 'http://wa-gateway.test/send'
            && $request->hasHeader('Authorization', 'Bearer rahasia')
            && $request['to'] === '6281111111111'
            && $request['message'] === 'Halo');
    }

    public function test_user_can_update_own_whatsapp_number(): void
    {
        $this->actingAs($this->pegawai)->get(route('profile.whatsapp'))->assertOk();

        $this->actingAs($this->pegawai)->patch(route('profile.whatsapp.update'), ['no_wa' => '0812-3456-7890'])
            ->assertRedirect(route('profile.whatsapp'));
        $this->assertSame('6281234567890', $this->pegawai->fresh()->no_wa);

        $this->actingAs($this->pegawai)->patch(route('profile.whatsapp.update'), ['no_wa' => 'abc'])
            ->assertSessionHasErrors('no_wa');
        $this->assertSame('6281234567890', $this->pegawai->fresh()->no_wa);

        $this->actingAs($this->pegawai)->patch(route('profile.whatsapp.update'), ['no_wa' => ''])
            ->assertRedirect();
        $this->assertNull($this->pegawai->fresh()->no_wa);
    }

    public function test_status_updates_are_dispatched_in_order(): void
    {
        Bus::fake([SendWhatsAppMessage::class]);
        $complaint = $this->makeComplaint();

        $this->actingAs($this->umum)->patch(route('umum.complaints.update', $complaint), ['status' => 'diproses']);
        $this->actingAs($this->umum)->patch(route('umum.complaints.update', $complaint), ['status' => 'selesai']);

        $statuses = Bus::dispatchedAfterResponse(SendWhatsAppMessage::class)
            ->map(fn ($job) => str_contains($job->message, 'Diproses') ? 'diproses' : (str_contains($job->message, 'Selesai') ? 'selesai' : '?'))
            ->values()
            ->all();

        $this->assertSame(['diproses', 'selesai'], $statuses);
    }

    public function test_message_falls_back_to_queue_when_gateway_unreachable(): void
    {
        Http::fake(['wa-gateway.test/*' => Http::response(['ok' => false], 500)]);
        config(['queue.default' => 'database']);
        Queue::fake();

        $job = new SendWhatsAppMessage('6281111111111', 'Halo');
        $job->setJob(new SyncJob(app(), '{}', 'sync', 'default'));
        $job->handle(app(WhatsAppGateway::class));

        Queue::assertPushed(SendWhatsAppMessage::class, fn ($queued) => $queued->to === '6281111111111');
    }

    public function test_queued_retry_rethrows_so_worker_can_retry(): void
    {
        Http::fake(['wa-gateway.test/*' => Http::response(['ok' => false], 500)]);

        $this->expectException(RequestException::class);
        (new SendWhatsAppMessage('6281111111111', 'Halo'))->handle(app(WhatsAppGateway::class));
    }

    public function test_status_message_matches_format(): void
    {
        $complaint = $this->makeComplaint();
        $complaint->update(['status' => 'selesai']);

        $message = (new SigapStatusUpdated($complaint))->toWhatsApp($this->pegawai);

        $this->assertStringStartsWith("✅ *UPDATE PENGADUAN SIGAP*\n\n*No. Tiket* : *{$complaint->ticket_id}*\n", $message);
        $this->assertStringContainsString("*Status* : *Selesai*\n\n*Link Detail* : ", $message);
    }
}
