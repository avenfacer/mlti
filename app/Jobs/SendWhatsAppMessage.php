<?php

namespace App\Jobs;

use App\Services\WhatsAppGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Meneruskan satu pesan ke gateway WA. Gateway langsung membalas (202) dan mengirim pesan
 * secara berurutan dari antreannya sendiri, sehingga urutan pesan tetap terjaga.
 *
 * Jalur normal: dijalankan sesaat setelah response (dispatchAfterResponse), tanpa menunggu worker.
 * Bila gateway tidak bisa dihubungi, pesan dilempar ke antrean Laravel untuk dicoba ulang.
 */
class SendWhatsAppMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60, 120];

    public function __construct(public string $to, public string $message) {}

    public function handle(WhatsAppGateway $gateway): void
    {
        try {
            $gateway->send($this->to, $this->message);
        } catch (Throwable $e) {
            $runningSync = $this->job?->getConnectionName() === 'sync';
            if (! $runningSync || config('queue.default') === 'sync') {
                throw $e;
            }

            Log::info('Gateway WA belum bisa dihubungi, pesan dimasukkan ke antrean.', ['to' => $this->to]);
            static::dispatch($this->to, $this->message)->onConnection(config('queue.default'));
        }
    }

    public function failed(?Throwable $exception): void
    {
        Log::warning('Gagal mengirim pesan WhatsApp.', [
            'to' => $this->to,
            'error' => $exception?->getMessage(),
        ]);
    }
}
