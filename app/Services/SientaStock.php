<?php

namespace App\Services;

use App\Models\SientaItem;
use App\Models\SientaStockMovement;
use DateTimeInterface;
use RuntimeException;

/**
 * Satu-satunya jalur perubahan stok SIENTA. Panggil di dalam DB::transaction():
 * baris barang dikunci, stok diperbarui, dan mutasi kartu kendali dicatat.
 */
class SientaStock
{
    public function in(SientaItem $item, int $qty, string $uraian, ?DateTimeInterface $at = null): SientaStockMovement
    {
        return $this->move($item, $qty, 0, $uraian, $at);
    }

    public function out(SientaItem $item, int $qty, string $uraian, ?DateTimeInterface $at = null): SientaStockMovement
    {
        return $this->move($item, 0, $qty, $uraian, $at);
    }

    private function move(SientaItem $item, int $in, int $out, string $uraian, ?DateTimeInterface $at): SientaStockMovement
    {
        $locked = SientaItem::whereKey($item->getKey())->lockForUpdate()->firstOrFail();
        $saldo = $locked->stok + $in - $out;
        if ($saldo < 0) {
            throw new RuntimeException("Stok {$locked->nama} tidak mencukupi (tersisa {$locked->stok}).");
        }

        $locked->update(['stok' => $saldo]);
        $item->setRawAttributes($locked->getAttributes(), true);

        return $locked->movements()->create([
            'tanggal' => $at ?? now(),
            'masuk' => $in,
            'keluar' => $out,
            'saldo' => $saldo,
            'uraian' => $uraian,
            'created_by' => auth()->id(),
        ]);
    }
}
