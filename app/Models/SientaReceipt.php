<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['no_kuitansi', 'tanggal', 'sumber', 'sienta_procurement_id', 'created_by'])]
class SientaReceipt extends Model
{
    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function lines()
    {
        return $this->hasMany(SientaReceiptItem::class);
    }

    public function procurement()
    {
        return $this->belongsTo(SientaProcurement::class, 'sienta_procurement_id');
    }

    public function total(): int
    {
        return (int) $this->lines->sum(fn ($l) => $l->jumlah * $l->harga);
    }
}
