<?php

namespace App\Models;

use App\Models\Concerns\HasSequentialCode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kode', 'user_nip', 'team_id', 'catatan', 'status', 'handled_by', 'handled_at', 'decision_note'])]
class SientaRequest extends Model
{
    use HasSequentialCode;

    public const CODE_PREFIX = 'PMT';

    public const CODE_DIGITS = 4;

    public const MENUNGGU = 'menunggu';

    public const DISETUJUI = 'disetujui';

    public const PENGADAAN = 'pengadaan';

    public const DITOLAK = 'ditolak';

    public const DIBATALKAN = 'dibatalkan';

    /** [label, warna badge Bootstrap] */
    public const STATUS_LABELS = [
        self::MENUNGGU => ['Menunggu Verifikasi', 'warning'],
        self::DISETUJUI => ['Disetujui', 'success'],
        self::PENGADAAN => ['Sebagian · Pengadaan', 'primary'],
        self::DITOLAK => ['Ditolak', 'danger'],
        self::DIBATALKAN => ['Dibatalkan', 'secondary'],
    ];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'kode';
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_nip', 'nip_lama');
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by', 'nip_lama');
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function lines()
    {
        return $this->hasMany(SientaRequestItem::class);
    }

    public function procurement()
    {
        return $this->hasOne(SientaProcurement::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::MENUNGGU;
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
