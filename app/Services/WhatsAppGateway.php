<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Klien HTTP untuk gateway WhatsApp (Baileys) di folder wa-gateway/.
 */
class WhatsAppGateway
{
    public function enabled(): bool
    {
        return (bool) config('services.whatsapp.enabled') && filled(config('services.whatsapp.url'));
    }

    /**
     * @param  string  $to  Nomor (62812...) atau ID grup (xxx@g.us).
     */
    public function send(string $to, string $message): void
    {
        Http::withToken((string) config('services.whatsapp.token'))
            ->acceptJson()
            ->timeout((int) config('services.whatsapp.timeout', 10))
            ->post(rtrim((string) config('services.whatsapp.url'), '/').'/send', [
                'to' => $to,
                'message' => $message,
            ])
            ->throw();
    }
}
