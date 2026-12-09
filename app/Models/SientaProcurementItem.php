<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['sienta_procurement_id', 'sienta_item_id', 'jumlah', 'harga'])]
class SientaProcurementItem extends Model
{
    public $timestamps = false;

    public function item()
    {
        return $this->belongsTo(SientaItem::class, 'sienta_item_id');
    }
}
