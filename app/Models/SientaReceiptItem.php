<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['sienta_receipt_id', 'sienta_item_id', 'jumlah', 'harga'])]
class SientaReceiptItem extends Model
{
    public $timestamps = false;

    public function receipt()
    {
        return $this->belongsTo(SientaReceipt::class, 'sienta_receipt_id');
    }

    public function item()
    {
        return $this->belongsTo(SientaItem::class, 'sienta_item_id');
    }
}
