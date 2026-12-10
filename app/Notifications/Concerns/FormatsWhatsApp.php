<?php

namespace App\Notifications\Concerns;

use Illuminate\Support\Carbon;

/**
 * Pembantu format pesan WhatsApp (gaya sama dengan notifikasi SIGAP):
 * judul tebal berikon, nomor tiket tebal, baris "*Label* : nilai", lalu tautan detail.
 */
trait FormatsWhatsApp
{
    /**
     * @param  array<string, string|null>  $fields  label => nilai; nilai kosong dilewati
     */
    protected function whatsAppMessage(string $heading, string $codeLabel, string $code, array $fields, string $url): string
    {
        $lines = [$heading, '', "*{$codeLabel}* : *{$code}*", ''];

        foreach ($fields as $label => $value) {
            if (filled($value)) {
                $lines[] = "*{$label}* : {$value}";
            }
        }

        $lines[] = '';
        $lines[] = '*Link Detail* : '.$url;

        return implode("\n", $lines);
    }

    /** Contoh: "Kamis, 26 November 2026, 09:00–11:00 WIB". */
    protected function whatsAppSchedule(Carbon $start, Carbon $end): string
    {
        $date = $start->copy()->locale('id')->translatedFormat('l, d F Y');

        if ($start->isSameDay($end)) {
            return "{$date}, {$start->format('H:i')}–{$end->format('H:i')} WIB";
        }

        return "{$date}, {$start->format('H:i')} – ".$end->copy()->locale('id')->translatedFormat('l, d F Y').", {$end->format('H:i')} WIB";
    }
}
