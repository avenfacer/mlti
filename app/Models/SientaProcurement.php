<?php

namespace App\Models;

use App\Models\Concerns\HasSequentialCode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kode', 'sienta_request_id', 'keterangan', 'status', 'decision_note', 'created_by'])]
class SientaProcurement extends Model
{
    use HasSequentialCode;

    public const CODE_PREFIX = 'PGD';

    public const CODE_DIGITS = 3;

    public const MENUNGGU = 'menunggu';

    public const DIBELI = 'dibeli';

    public const DITOLAK = 'ditolak';

    public const STATUS_LABELS = [
        self::MENUNGGU => ['Menunggu Pembelian', 'warning'],
        self::DIBELI => ['Sudah Dibeli', 'success'],
        self::DITOLAK => ['Ditolak', 'danger'],
    ];

    public function getRouteKeyName(): string
    {
        return 'kode';
    }

    public function lines()
    {
        return $this->hasMany(SientaProcurementItem::class);
    }

    public function request()
    {
        return $this->belongsTo(SientaRequest::class, 'sienta_request_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'nip_lama');
    }

    public function receipt()
    {
        return $this->hasOne(SientaReceipt::class);
    }

    public function total(): int
    {
        return (int) $this->lines->sum(fn ($l) => $l->jumlah * $l->harga);
    }

    public function sourceLabel(): string
    {
        return $this->request ? 'Kekurangan permintaan '.$this->request->kode : 'Stok minimum';
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status][0] ?? ucfirst($this->status);
    }

    public function statusColor(): string
    {
        return self::STATUS_LABELS[$this->status][1] ?? 'secondary';
    }
}
