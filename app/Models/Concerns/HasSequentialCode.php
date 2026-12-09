<?php

namespace App\Models\Concerns;

/**
 * Kode berurutan per bulan, mis. PMT-2612-0001. Model memakai konstanta CODE_PREFIX
 * dan CODE_DIGITS; kolom kode harus `kode` dan unik.
 */
trait HasSequentialCode
{
    protected static function bootHasSequentialCode(): void
    {
        static::creating(function (self $model): void {
            if ($model->kode) {
                return;
            }

            $prefix = static::CODE_PREFIX.'-'.now()->format('ym').'-';
            $last = static::where('kode', 'like', $prefix.'%')->orderByDesc('kode')->value('kode');
            $next = $last ? (int) substr($last, strlen($prefix)) + 1 : 1;
            $model->kode = $prefix.str_pad((string) $next, static::CODE_DIGITS, '0', STR_PAD_LEFT);
        });
    }
}
