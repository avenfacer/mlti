<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['sienta_request_id', 'sienta_item_id', 'jumlah', 'disetujui'])]
class SientaRequestItem extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['jumlah' => 'integer', 'disetujui' => 'integer'];
    }

    public function request()
    {
        return $this->belongsTo(SientaRequest::class, 'sienta_request_id');
    }

    public function item()
    {
        return $this->belongsTo(SientaItem::class, 'sienta_item_id');
    }
}
