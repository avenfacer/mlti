<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Satu baris kartu kendali. Ditulis hanya oleh App\Services\SientaStock. */
#[Fillable(['sienta_item_id', 'tanggal', 'masuk', 'keluar', 'saldo', 'uraian', 'created_by'])]
class SientaStockMovement extends Model
{
    protected function casts(): array
    {
        return ['tanggal' => 'datetime', 'masuk' => 'integer', 'keluar' => 'integer', 'saldo' => 'integer'];
    }

    public function item()
    {
        return $this->belongsTo(SientaItem::class, 'sienta_item_id');
    }
}
