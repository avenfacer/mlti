<?php

namespace Tests\Feature;

use App\Models\SientaItem;
use App\Models\SientaProcurement;
use App\Models\SientaRequest;
use App\Models\Team;
use App\Models\User;
use App\Notifications\SientaNotification;
use App\Services\SientaStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SientaTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    private User $umum;

    private SientaItem $paper;

    private SientaItem $toner;

    protected function setUp(): void
    {
        parent::setUp();
        Team::create(['id' => 1, 'fungsi' => 'Umum']);
        Team::create(['id' => 2, 'fungsi' => 'IPDS']);
        $this->employee = User::create(['nip_lama' => 340011001, 'name' => 'Pegawai Satu', 'password' => bcrypt('password'), 'fungsi' => 2]);
        $this->umum = User::create(['nip_lama' => 340011002, 'name' => 'Petugas Umum', 'password' => bcrypt('password'), 'fungsi' => 1, 'is_umum' => 1]);

        $this->paper = SientaItem::create(['kode' => 'ATK-001', 'nama' => 'Kertas HVS A4', 'kategori' => 'Kertas', 'satuan' => 'Rim', 'stok' => 0, 'stok_min' => 5, 'harga' => 52000]);
        $this->toner = SientaItem::create(['kode' => 'ATK-002', 'nama' => 'Toner HP 85A', 'kategori' => 'Tinta & Toner', 'satuan' => 'Pcs', 'stok' => 0, 'stok_min' => 2, 'harga' => 420000]);
        app(SientaStock::class)->in($this->paper, 10, 'Stok awal');
        app(SientaStock::class)->in($this->toner, 1, 'Stok awal');
    }

    private function submitRequest(): SientaRequest
    {
        $this->actingAs($this->employee)->post(route('sienta.store'), [
            'team_id' => 2,
            'catatan' => 'Untuk pencacahan',
            'items' => [['id' => $this->paper->id, 'jumlah' => 4], ['id' => $this->toner->id, 'jumlah' => 3]],
        ])->assertSessionHasNoErrors();

        return SientaRequest::latest('id')->firstOrFail();
    }

    public function test_employee_can_request_items_and_umum_is_notified(): void
    {
        Notification::fake();
        $this->actingAs($this->employee)->get(route('sienta.create'))->assertOk()->assertSee('Kertas HVS A4');

        $request = $this->submitRequest();

        $this->assertMatchesRegularExpression('/^PMT-\d{4}-0001$/', $request->kode);
        $this->assertSame(SientaRequest::MENUNGGU, $request->status);
        $this->assertSame(2, $request->lines()->count());
        Notification::assertSentTo($this->umum, SientaNotification::class);
        $this->actingAs($this->employee)->get(route('sienta.history'))->assertOk()->assertSee($request->kode);
        $this->actingAs($this->employee)->get(route('sienta.show', $request))->assertOk()->assertSee('Menunggu Verifikasi');
    }

    public function test_umum_approves_partially_and_forwards_shortage_to_procurement(): void
    {
        Notification::fake();
        $request = $this->submitRequest();
        [$paperLine, $tonerLine] = $request->lines()->orderBy('id')->get();

        $this->actingAs($this->umum)->get(route('umum.sienta.requests.show', $request))->assertOk()->assertSee('Tindak Lanjut');
        $this->actingAs($this->umum)->post(route('umum.sienta.requests.decide', $request), [
            'aksi' => 'setujui',
            'disetujui' => [$paperLine->id => 4, $tonerLine->id => 1],
            'ajukan_kekurangan' => 1,
        ])->assertSessionHasNoErrors();

        $request->refresh();
        $this->assertSame(SientaRequest::PENGADAAN, $request->status);
        $this->assertSame(6, $this->paper->fresh()->stok);
        $this->assertSame(0, $this->toner->fresh()->stok);
        $this->assertSame(1, $tonerLine->fresh()->disetujui);

        $procurement = $request->procurement;
        $this->assertNotNull($procurement);
        $this->assertSame(2, $procurement->lines->first()->jumlah);
        $this->assertSame(6, $this->paper->movements()->latest('id')->value('saldo'));
        Notification::assertSentTo($this->employee, SientaNotification::class);
    }

    public function test_cannot_approve_more_than_stock(): void
    {
        $request = $this->submitRequest();
        $tonerLine = $request->lines()->where('sienta_item_id', $this->toner->id)->first();

        $this->actingAs($this->umum)->post(route('umum.sienta.requests.decide', $request), [
            'aksi' => 'setujui', 'disetujui' => [$tonerLine->id => 3],
        ])->assertSessionHasErrors('disetujui');

        $this->assertSame(1, $this->toner->fresh()->stok);
        $this->assertSame(10, $this->paper->fresh()->stok, 'Transaksi harus dibatalkan seluruhnya.');
        $this->assertTrue($request->fresh()->isPending());
    }

    public function test_rejection_requires_reason(): void
    {
        $request = $this->submitRequest();

        $this->actingAs($this->umum)->post(route('umum.sienta.requests.decide', $request), ['aksi' => 'tolak'])
            ->assertSessionHasErrors('catatan');
        $this->actingAs($this->umum)->post(route('umum.sienta.requests.decide', $request), ['aksi' => 'tolak', 'catatan' => 'Stok untuk kegiatan prioritas'])
            ->assertSessionHasNoErrors();

        $this->assertSame(SientaRequest::DITOLAK, $request->fresh()->status);
        $this->assertSame(10, $this->paper->fresh()->stok);
    }

    public function test_owner_can_cancel_and_others_cannot_see_request(): void
    {
        $request = $this->submitRequest();
        $other = User::create(['nip_lama' => 340011003, 'name' => 'Pegawai Lain', 'password' => bcrypt('password'), 'fungsi' => 1]);

        $this->actingAs($other)->get(route('sienta.show', $request))->assertForbidden();
        $this->actingAs($other)->post(route('sienta.cancel', $request))->assertForbidden();
        $this->actingAs($this->employee)->post(route('sienta.cancel', $request))->assertRedirect(route('sienta.history'));
        $this->assertSame(SientaRequest::DIBATALKAN, $request->fresh()->status);
    }

    public function test_receipt_adds_stock_updates_price_and_closes_procurement(): void
    {
        $this->actingAs($this->umum)->post(route('umum.sienta.procurement.store'), [
            'keterangan' => 'Stok triwulan',
            'items' => [['id' => $this->toner->id, 'jumlah' => 3], ['jumlah' => 9]], // baris tanpa centang diabaikan
        ])->assertSessionHasNoErrors();
        $procurement = SientaProcurement::firstOrFail();
        $this->assertSame(1, $procurement->lines()->count());

        $this->actingAs($this->umum)->get(route('umum.sienta.incoming', ['pengadaan' => $procurement->kode]))->assertOk()->assertSee($procurement->kode);
        $this->actingAs($this->umum)->post(route('umum.sienta.incoming.store'), [
            'no_kuitansi' => 'KW-001',
            'tanggal' => now()->toDateString(),
            'sumber' => 'CV Sinar Jaya',
            'sienta_procurement_id' => $procurement->id,
            'lines' => [['id' => $this->toner->id, 'jumlah' => 3, 'harga' => 450000]],
        ])->assertSessionHasNoErrors();

        $this->assertSame(4, $this->toner->fresh()->stok);
        $this->assertSame(450000, $this->toner->fresh()->harga);
        $this->assertSame(SientaProcurement::DIBELI, $procurement->fresh()->status);
    }

    public function test_item_management_and_reports(): void
    {
        $this->actingAs($this->umum)->post(route('umum.sienta.items.store'), [
            'kode' => 'ATK-003', 'nama' => 'Pulpen Hitam', 'kategori' => 'Alat Tulis', 'satuan' => 'Pcs', 'stok_min' => 10, 'harga' => 2500, 'stok_awal' => 30,
        ])->assertSessionHasNoErrors();
        $pen = SientaItem::where('kode', 'ATK-003')->firstOrFail();
        $this->assertSame(30, $pen->stok);

        $this->actingAs($this->umum)->put(route('umum.sienta.items.update', $pen), [
            'kode' => 'ATK-003', 'nama' => 'Pulpen Hitam 0.5', 'kategori' => 'Alat Tulis', 'satuan' => 'Pcs', 'stok_min' => 12, 'harga' => 3000,
        ])->assertSessionHasNoErrors();
        $this->assertSame(30, $pen->fresh()->stok);
        $this->actingAs($this->umum)->post(route('umum.sienta.items.toggle', $pen));
        $this->assertFalse($pen->fresh()->aktif);

        foreach (['dashboard', 'requests', 'items', 'incoming', 'procurement', 'reports'] as $page) {
            $this->actingAs($this->umum)->get(route('umum.sienta.'.$page))->assertOk();
        }
        $this->actingAs($this->umum)->get(route('umum.sienta.reports', ['tab' => 'kartu', 'barang' => $pen->id]))
            ->assertOk()->assertSee('Stok awal');
        $csv = $this->actingAs($this->umum)->get(route('umum.sienta.reports.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('"Pulpen Hitam 0.5";"Alat Tulis";Pcs;0;30;0;30;3000;90000', $csv);
    }

    public function test_employee_cannot_open_umum_pages(): void
    {
        $this->actingAs($this->employee)->get(route('umum.sienta.dashboard'))->assertRedirect(route('dashboard'));
    }
}
