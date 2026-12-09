<?php

namespace App\Http\Controllers;

use App\Models\SientaItem;
use App\Models\SientaRequest;
use App\Models\Team;
use App\Models\User;
use App\Notifications\SientaNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * SIENTA (Sistem Inventori ATK) — sisi pegawai: membuat permintaan barang persediaan
 * dan memantau statusnya. Verifikasi & penyerahan barang ada di Umum\SientaAdminController.
 */
class SientaController extends Controller
{
    public function create()
    {
        $items = SientaItem::active()->orderBy('kategori')->orderBy('nama')->get();

        return view('sienta.create', [
            'items' => $items,
            'categories' => $items->pluck('kategori')->unique()->values(),
            'teams' => Team::orderBy('fungsi')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'team_id' => ['required', 'exists:teams,id'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'distinct', 'exists:sienta_items,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:9999'],
        ], [
            'items.required' => 'Pilih minimal satu barang.',
            'team_id.required' => 'Pilih tim / ruangan.',
        ]);

        $sientaRequest = DB::transaction(function () use ($data, $request) {
            $sientaRequest = SientaRequest::create([
                'user_nip' => $request->user()->nip_lama,
                'team_id' => $data['team_id'],
                'catatan' => $data['catatan'] ?? null,
                'status' => SientaRequest::MENUNGGU,
            ]);
            foreach ($data['items'] as $line) {
                $sientaRequest->lines()->create(['sienta_item_id' => $line['id'], 'jumlah' => $line['jumlah']]);
            }

            return $sientaRequest;
        });

        Notification::send(
            User::where('is_umum', 1)->get(),
            new SientaNotification(
                $sientaRequest->kode,
                'Permintaan Barang Baru',
                $request->user()->name.' meminta '.count($data['items']).' jenis barang persediaan.',
                route('umum.sienta.requests.show', $sientaRequest),
            )
        );

        return redirect()->route('sienta.show', $sientaRequest)
            ->with('success', "Permintaan {$sientaRequest->kode} berhasil dikirim dan menunggu verifikasi Tim Umum.");
    }

    public function history(Request $request)
    {
        return view('sienta.history', [
            'requests' => SientaRequest::with('lines.item', 'team')
                ->where('user_nip', $request->user()->nip_lama)
                ->latest('id')->paginate(15),
        ]);
    }

    public function show(Request $request, SientaRequest $sientaRequest)
    {
        abort_unless((int) $sientaRequest->user_nip === (int) $request->user()->nip_lama, 403);

        return view('sienta.show', ['request' => $sientaRequest->load('lines.item', 'team', 'user', 'handler', 'procurement'), 'admin' => false]);
    }

    public function cancel(Request $request, SientaRequest $sientaRequest)
    {
        abort_unless((int) $sientaRequest->user_nip === (int) $request->user()->nip_lama, 403);
        if (! $sientaRequest->isPending()) {
            return back()->with('error', 'Permintaan yang sudah diproses tidak dapat dibatalkan.');
        }

        $sientaRequest->update(['status' => SientaRequest::DIBATALKAN]);

        return redirect()->route('sienta.history')->with('success', "Permintaan {$sientaRequest->kode} dibatalkan.");
    }
}
