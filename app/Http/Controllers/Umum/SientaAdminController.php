<?php

namespace App\Http\Controllers\Umum;

use App\Http\Controllers\Controller;
use App\Models\SientaItem;
use App\Models\SientaProcurement;
use App\Models\SientaReceipt;
use App\Models\SientaReceiptItem;
use App\Models\SientaRequest;
use App\Models\SientaRequestItem;
use App\Models\SientaStockMovement;
use App\Notifications\SientaNotification;
use App\Services\SientaStock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * SIENTA sisi Tim Umum (gudang persediaan): verifikasi permintaan, data barang,
 * barang masuk, pengadaan, serta laporan stok & kartu kendali.
 */
class SientaAdminController extends Controller
{
    public function __construct(private SientaStock $stock) {}

    /* ------------------------------------------------------------------ Dashboard */

    public function dashboard(Request $request)
    {
        [$start, $end] = $this->month($request);
        $items = SientaItem::active();

        $purchase = (int) SientaReceiptItem::whereHas('receipt', fn ($q) => $q->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()]))
            ->sum(DB::raw('jumlah * harga'));

        $topItems = SientaStockMovement::with('item')->where('keluar', '>', 0)->whereBetween('tanggal', [$start, $end])
            ->selectRaw('sienta_item_id, SUM(keluar) as total')->groupBy('sienta_item_id')
            ->orderByDesc('total')->limit(5)->get()
            ->map(fn ($m) => [$m->item->nama, (int) $m->total]);

        $perTeam = SientaRequestItem::query()
            ->join('sienta_requests', 'sienta_requests.id', '=', 'sienta_request_items.sienta_request_id')
            ->join('teams', 'teams.id', '=', 'sienta_requests.team_id')
            ->whereBetween('sienta_requests.handled_at', [$start, $end])
            ->where('sienta_request_items.disetujui', '>', 0)
            ->selectRaw('teams.fungsi as tim, SUM(sienta_request_items.disetujui) as total')
            ->groupBy('teams.fungsi')->orderByDesc('total')->limit(6)->get()
            ->map(fn ($r) => [$r->tim, (int) $r->total]);

        return view('sienta.umum.dashboard', [
            'period' => $start,
            'stats' => [
                ['Jenis Barang', (clone $items)->count(), 'bi-box-seam', 'primary'],
                ['Total Stok', number_format((clone $items)->sum('stok'), 0, ',', '.'), 'bi-stack', 'info'],
                ['Stok Menipis', (clone $items)->low()->count(), 'bi-exclamation-triangle', 'danger'],
                ['Permintaan', SientaRequest::whereBetween('created_at', [$start, $end])->where('status', '!=', SientaRequest::DIBATALKAN)->count(), 'bi-cart-check', 'success'],
                ['Perlu Verifikasi', SientaRequest::where('status', SientaRequest::MENUNGGU)->count(), 'bi-hourglass-split', 'warning'],
                ['Pembelian', $this->shortRupiah($purchase), 'bi-receipt', 'secondary'],
            ],
            'lowStock' => (clone $items)->low()->orderBy('stok')->limit(8)->get(),
            'latest' => SientaRequest::with('user', 'team', 'lines')->latest('id')->limit(5)->get(),
            'topItems' => $topItems,
            'perTeam' => $perTeam,
        ]);
    }

    /* ------------------------------------------------------------------ Permintaan */

    public function requests(Request $request)
    {
        $status = $request->query('status');
        $status = array_key_exists((string) $status, SientaRequest::STATUS_LABELS) ? $status : null;

        $query = SientaRequest::with('user', 'team', 'lines.item')
            ->when($request->filled('bulan'), function ($q) use ($request) {
                [$start, $end] = $this->month($request);
                $q->whereBetween('created_at', [$start, $end]);
            })
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->query('q').'%';
                $q->where(fn ($w) => $w->where('kode', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term))
                    ->orWhereHas('team', fn ($t) => $t->where('fungsi', 'like', $term)));
            });

        return view('sienta.umum.requests', [
            'status' => $status,
            'counts' => (clone $query)->toBase()->reorder()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'requests' => $query->when($status, fn ($q) => $q->where('status', $status))
                ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [SientaRequest::MENUNGGU])
                ->latest('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function requestShow(SientaRequest $sientaRequest)
    {
        return view('sienta.show', ['request' => $sientaRequest->load('lines.item', 'team', 'user', 'handler', 'procurement'), 'admin' => true]);
    }

    public function decide(Request $request, SientaRequest $sientaRequest)
    {
        $data = $request->validate([
            'aksi' => ['required', Rule::in(['setujui', 'tolak'])],
            'catatan' => ['nullable', 'required_if:aksi,tolak', 'string', 'max:500'],
            'disetujui' => ['array'],
            'disetujui.*' => ['nullable', 'integer', 'min:0'],
            'ajukan_kekurangan' => ['boolean'],
        ], ['catatan.required_if' => 'Tuliskan alasan penolakan.']);

        if (! $sientaRequest->isPending()) {
            return back()->with('error', 'Permintaan ini sudah diproses.');
        }

        $sientaRequest->load('lines.item', 'team');

        if ($data['aksi'] === 'tolak') {
            DB::transaction(function () use ($sientaRequest, $data, $request) {
                $sientaRequest->lines()->update(['disetujui' => 0]);
                $this->close($sientaRequest, SientaRequest::DITOLAK, $data['catatan'], $request);
            });
            $this->notifyRequester($sientaRequest, 'Permintaan Barang Ditolak', 'Permintaan '.$sientaRequest->kode.' ditolak. Alasan: '.$data['catatan']);

            return redirect()->route('umum.sienta.requests')->with('success', "Permintaan {$sientaRequest->kode} ditolak.");
        }

        $approved = $sientaRequest->lines->mapWithKeys(fn ($line) => [
            $line->id => min((int) ($data['disetujui'][$line->id] ?? 0), $line->jumlah),
        ]);
        $withShortage = $request->boolean('ajukan_kekurangan');
        if ($approved->sum() === 0 && ! $withShortage) {
            throw ValidationException::withMessages(['disetujui' => 'Isi jumlah yang disetujui, atau tolak permintaan ini.']);
        }

        try {
            $procurement = DB::transaction(function () use ($sientaRequest, $approved, $withShortage, $data, $request) {
                $shortage = [];
                foreach ($sientaRequest->lines as $line) {
                    $qty = $approved[$line->id];
                    if ($qty > 0) {
                        $this->stock->out($line->item, $qty, 'Permintaan '.$sientaRequest->kode.' · '.($sientaRequest->team->fungsi ?? $sientaRequest->user->name));
                    }
                    $line->update(['disetujui' => $qty]);
                    if ($line->jumlah > $qty) {
                        $shortage[] = ['sienta_item_id' => $line->sienta_item_id, 'jumlah' => $line->jumlah - $qty, 'harga' => $line->item->harga];
                    }
                }

                $procurement = null;
                if ($withShortage && $shortage) {
                    $procurement = SientaProcurement::create([
                        'sienta_request_id' => $sientaRequest->id,
                        'keterangan' => 'Pemenuhan kekurangan permintaan '.$sientaRequest->kode,
                        'status' => SientaProcurement::MENUNGGU,
                        'created_by' => $request->user()->nip_lama,
                    ]);
                    $procurement->lines()->createMany($shortage);
                }

                $this->close($sientaRequest, $procurement ? SientaRequest::PENGADAAN : SientaRequest::DISETUJUI, $data['catatan'] ?? null, $request);

                return $procurement;
            });
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['disetujui' => $e->getMessage()]);
        }

        $message = 'Permintaan '.$sientaRequest->kode.' disetujui. Silakan ambil barang di gudang persediaan.'
            .($procurement ? ' Kekurangan barang diajukan ke pengadaan ('.$procurement->kode.').' : '');
        $this->notifyRequester($sientaRequest, 'Permintaan Barang Disetujui', $message);

        return redirect()->route('umum.sienta.requests.show', $sientaRequest)
            ->with('success', "Permintaan {$sientaRequest->kode} disetujui dan stok telah dikurangi.".($procurement ? " Usulan {$procurement->kode} dibuat." : ''));
    }

    /* ------------------------------------------------------------------ Data barang */

    public function items(Request $request)
    {
        $items = SientaItem::orderBy('kategori')->orderBy('nama')->get();

        return view('sienta.umum.items', [
            'items' => $items,
            'categories' => collect(SientaItem::CATEGORIES)->merge($items->pluck('kategori'))->unique()->values(),
        ]);
    }

    public function itemStore(Request $request)
    {
        $data = $this->validateItem($request) + $request->validate(['stok_awal' => ['nullable', 'integer', 'min:0']]);

        DB::transaction(function () use ($data) {
            $item = SientaItem::create(collect($data)->except('stok_awal')->all() + ['stok' => 0]);
            if (($data['stok_awal'] ?? 0) > 0) {
                $this->stock->in($item, (int) $data['stok_awal'], 'Stok awal');
            }
        });

        return back()->with('success', "Barang {$data['nama']} ditambahkan.");
    }

    public function itemUpdate(Request $request, SientaItem $item)
    {
        $item->update($this->validateItem($request, $item));

        return back()->with('success', "Barang {$item->nama} diperbarui.");
    }

    public function itemToggle(SientaItem $item)
    {
        $item->update(['aktif' => ! $item->aktif]);

        return back()->with('success', "Barang {$item->nama} ".($item->aktif ? 'diaktifkan kembali.' : 'dinonaktifkan dan tidak tampil di katalog.'));
    }

    /* ------------------------------------------------------------------ Barang masuk */

    public function incoming(Request $request)
    {
        $procurement = $request->filled('pengadaan')
            ? SientaProcurement::with('lines')->where('kode', $request->query('pengadaan'))->where('status', SientaProcurement::MENUNGGU)->first()
            : null;

        return view('sienta.umum.incoming', [
            'items' => SientaItem::orderBy('nama')->get(),
            'procurement' => $procurement,
            'receipts' => SientaReceipt::with('lines', 'procurement')->latest('tanggal')->latest('id')->paginate(10),
            'sources' => SientaReceipt::distinct()->orderBy('sumber')->pluck('sumber'),
        ]);
    }

    public function incomingStore(Request $request)
    {
        $data = $request->validate([
            'no_kuitansi' => ['required', 'string', 'max:60'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'sumber' => ['required', 'string', 'max:255'],
            'sienta_procurement_id' => ['nullable', Rule::exists('sienta_procurements', 'id')->where('status', SientaProcurement::MENUNGGU)],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.id' => ['required', 'distinct', 'exists:sienta_items,id'],
            'lines.*.jumlah' => ['required', 'integer', 'min:1'],
            'lines.*.harga' => ['required', 'integer', 'min:0'],
        ], [
            'lines.required' => 'Tambahkan minimal satu barang.',
            'lines.*.id.distinct' => 'Barang yang sama tercantum lebih dari sekali.',
        ]);

        $receipt = DB::transaction(function () use ($data, $request) {
            $receipt = SientaReceipt::create(collect($data)->only('no_kuitansi', 'tanggal', 'sumber', 'sienta_procurement_id')->all() + ['created_by' => $request->user()->nip_lama]);
            $items = SientaItem::findMany(collect($data['lines'])->pluck('id'))->keyBy('id');
            foreach ($data['lines'] as $line) {
                $item = $items[$line['id']];
                $receipt->lines()->create(['sienta_item_id' => $item->id, 'jumlah' => $line['jumlah'], 'harga' => $line['harga']]);
                $this->stock->in($item, (int) $line['jumlah'], 'Barang masuk '.$receipt->no_kuitansi.' · '.$receipt->sumber);
                $item->update(['harga' => $line['harga']]); // harga terakhir jadi acuan pengadaan & nilai persediaan
            }
            if ($receipt->sienta_procurement_id) {
                SientaProcurement::whereKey($receipt->sienta_procurement_id)->update(['status' => SientaProcurement::DIBELI]);
            }

            return $receipt;
        });

        return redirect()->route('umum.sienta.incoming')->with('success', "Barang masuk {$receipt->no_kuitansi} tersimpan; stok ".count($data['lines']).' jenis barang bertambah.');
    }

    /* ------------------------------------------------------------------ Pengadaan */

    public function procurement()
    {
        // Barang yang sudah ada di usulan berjalan: [item_id => kode usulan], agar tidak diusulkan dua kali.
        $pending = SientaProcurement::with('lines')->where('status', SientaProcurement::MENUNGGU)->get()
            ->flatMap(fn ($p) => $p->lines->mapWithKeys(fn ($l) => [$l->sienta_item_id => $p->kode]));

        return view('sienta.umum.procurement', [
            'proposals' => SientaProcurement::with('lines', 'request')->latest('id')->paginate(10),
            'needs' => SientaItem::active()->low()->orderBy('stok')->get(),
            'pending' => $pending,
            'items' => SientaItem::active()->orderBy('nama')->get(),
        ]);
    }

    public function procurementStore(Request $request)
    {
        $lines = collect($request->input('items', []))->filter(fn ($l) => ! empty($l['id']))->values();
        $request->merge(['items' => $lines->all()]);
        $data = $request->validate([
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'distinct', 'exists:sienta_items,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ], ['items.required' => 'Centang minimal satu barang untuk diusulkan.']);

        $procurement = DB::transaction(function () use ($data, $request) {
            $procurement = SientaProcurement::create([
                'keterangan' => $data['keterangan'] ?? null,
                'status' => SientaProcurement::MENUNGGU,
                'created_by' => $request->user()->nip_lama,
            ]);
            $prices = SientaItem::findMany(collect($data['items'])->pluck('id'))->pluck('harga', 'id');
            foreach ($data['items'] as $line) {
                $procurement->lines()->create(['sienta_item_id' => $line['id'], 'jumlah' => $line['jumlah'], 'harga' => $prices[$line['id']]]);
            }

            return $procurement;
        });

        return redirect()->route('umum.sienta.procurement')->with('success', "Usulan pengadaan {$procurement->kode} dibuat.");
    }

    public function procurementShow(SientaProcurement $procurement)
    {
        return view('sienta.umum.procurement-show', ['procurement' => $procurement->load('lines.item', 'request.team', 'creator', 'receipt')]);
    }

    public function procurementReject(Request $request, SientaProcurement $procurement)
    {
        $data = $request->validate(['catatan' => ['required', 'string', 'max:500']], ['catatan.required' => 'Tuliskan alasan penolakan.']);
        if ($procurement->status !== SientaProcurement::MENUNGGU) {
            return back()->with('error', 'Usulan ini sudah diproses.');
        }
        $procurement->update(['status' => SientaProcurement::DITOLAK, 'decision_note' => $data['catatan']]);

        return back()->with('success', "Usulan {$procurement->kode} ditolak.");
    }

    /* ------------------------------------------------------------------ Laporan */

    public function reports(Request $request)
    {
        [$start, $end] = $this->month($request);
        $tab = $request->query('tab') === 'kartu' ? 'kartu' : 'stok';
        $items = SientaItem::orderBy('nama')->get();
        $selected = $items->firstWhere('id', (int) $request->query('barang')) ?? $items->first();

        $ledger = collect();
        $opening = 0;
        if ($tab === 'kartu' && $selected) {
            $opening = (int) $selected->movements()->where('tanggal', '<', $start)->latest('id')->value('saldo');
            $ledger = $selected->movements()->whereBetween('tanggal', [$start, $end])->orderBy('id')->get();
        }

        return view('sienta.umum.reports', [
            'tab' => $tab,
            'period' => $start,
            'items' => $items,
            'rows' => $tab === 'stok' ? $this->stockReport($items, $start, $end) : collect(),
            'selected' => $selected,
            'opening' => $opening,
            'ledger' => $ledger,
        ]);
    }

    public function reportsExport(Request $request)
    {
        [$start, $end] = $this->month($request);
        $rows = $this->stockReport(SientaItem::orderBy('nama')->get(), $start, $end);

        return response()->streamDownload(function () use ($rows, $start) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Laporan Stok Persediaan '.$start->translatedFormat('F Y')], ';');
            fputcsv($out, ['Kode', 'Nama Barang', 'Kategori', 'Satuan', 'Saldo Awal', 'Masuk', 'Keluar', 'Saldo Akhir', 'Harga Satuan', 'Nilai'], ';');
            foreach ($rows as $r) {
                fputcsv($out, [$r['item']->kode, $r['item']->nama, $r['item']->kategori, $r['item']->satuan, $r['awal'], $r['masuk'], $r['keluar'], $r['akhir'], $r['item']->harga, $r['akhir'] * $r['item']->harga], ';');
            }
            fclose($out);
        }, 'laporan-stok-'.$start->format('Y-m').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* ------------------------------------------------------------------ Helper */

    /** @return array{0: Carbon, 1: Carbon} */
    private function month(Request $request): array
    {
        $value = (string) $request->query('bulan');
        $start = preg_match('/^\d{4}-\d{2}$/', $value) ? Carbon::createFromFormat('!Y-m', $value) : now()->startOfMonth();

        return [$start->copy()->startOfMonth(), $start->copy()->endOfMonth()];
    }

    /** Saldo awal = saldo mutasi terakhir sebelum bulan; masuk/keluar = jumlah mutasi dalam bulan. */
    private function stockReport(Collection $items, Carbon $start, Carbon $end): Collection
    {
        $lastIds = SientaStockMovement::where('tanggal', '<', $start)->selectRaw('MAX(id) as id')->groupBy('sienta_item_id')->pluck('id');
        $opening = SientaStockMovement::whereIn('id', $lastIds)->pluck('saldo', 'sienta_item_id');
        $flows = SientaStockMovement::whereBetween('tanggal', [$start, $end])
            ->selectRaw('sienta_item_id, SUM(masuk) as masuk, SUM(keluar) as keluar')->groupBy('sienta_item_id')->get()->keyBy('sienta_item_id');

        return $items->map(function ($item) use ($opening, $flows) {
            $awal = (int) ($opening[$item->id] ?? 0);
            $masuk = (int) ($flows[$item->id]->masuk ?? 0);
            $keluar = (int) ($flows[$item->id]->keluar ?? 0);

            return compact('item', 'awal', 'masuk', 'keluar') + ['akhir' => $awal + $masuk - $keluar];
        });
    }

    private function validateItem(Request $request, ?SientaItem $item = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('sienta_items', 'kode')->ignore($item)],
            'nama' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:50'],
            'satuan' => ['required', 'string', 'max:30'],
            'stok_min' => ['required', 'integer', 'min:0'],
            'harga' => ['required', 'integer', 'min:0'],
        ]);
    }

    private function close(SientaRequest $sientaRequest, string $status, ?string $note, Request $request): void
    {
        $sientaRequest->update([
            'status' => $status,
            'decision_note' => $note,
            'handled_by' => $request->user()->nip_lama,
            'handled_at' => now(),
        ]);
    }

    private function notifyRequester(SientaRequest $sientaRequest, string $title, string $message): void
    {
        $sientaRequest->user?->notify(new SientaNotification($sientaRequest->kode, $title, $message, route('sienta.show', $sientaRequest)));
    }

    private function shortRupiah(int $value): string
    {
        return match (true) {
            $value >= 1_000_000_000 => 'Rp '.number_format($value / 1_000_000_000, 1, ',', '.').' M',
            $value >= 1_000_000 => 'Rp '.number_format($value / 1_000_000, 1, ',', '.').' jt',
            default => 'Rp '.number_format($value, 0, ',', '.'),
        };
    }
}
