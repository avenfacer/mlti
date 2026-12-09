<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kode', 'nama', 'kategori', 'satuan', 'stok', 'stok_min', 'harga', 'aktif'])]
class SientaItem extends Model
{
    public const CATEGORIES = ['Kertas', 'Alat Tulis', 'Map & Arsip', 'Tinta & Toner', 'Perlengkapan', 'Lainnya'];

    public const ICONS = ['Kertas' => 'bi-file-earmark', 'Alat Tulis' => 'bi-pen', 'Map & Arsip' => 'bi-folder2', 'Tinta & Toner' => 'bi-droplet-half', 'Perlengkapan' => 'bi-paperclip'];

    protected function casts(): array
    {
        return ['stok' => 'integer', 'stok_min' => 'integer', 'harga' => 'integer', 'aktif' => 'boolean'];
    }

    public function movements()
    {
        return $this->hasMany(SientaStockMovement::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /** Stok di bawah atau sama dengan batas minimum. */
    public function scopeLow(Builder $query): Builder
    {
        return $query->whereColumn('stok', '<=', 'stok_min');
    }

    public function isLow(): bool
    {
        return $this->stok <= $this->stok_min;
    }

    public function icon(): string
    {
        return self::ICONS[$this->kategori] ?? 'bi-box';
    }

    /** Lebar bar stok (%), 100% = tiga kali stok minimum. */
    public function stockPercent(): int
    {
        if ($this->stok === 0) {
            return 100;
        }

        return (int) max(4, min(100, $this->stok_min ? $this->stok / ($this->stok_min * 3) * 100 : 100));
    }

    public function stockTone(): string
    {
        return $this->stok === 0 ? 'empty' : ($this->isLow() ? 'low' : '');
    }
}
