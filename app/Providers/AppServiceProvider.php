<?php

namespace App\Providers;

use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Blade::directive('title', function ($expression) {
            return "<?php \$__env->startSection('title', $expression); ?>";
        });

        Paginator::useBootstrapFive();

        // Nama hari/bulan dan "x menit yang lalu" dalam Bahasa Indonesia (UI berbahasa Indonesia).
        Carbon::setLocale('id');

        // Kanal notifikasi 'whatsapp' (gateway Baileys, lihat wa-gateway/).
        $this->callAfterResolving(ChannelManager::class, function (ChannelManager $channels) {
            $channels->extend('whatsapp', fn ($app) => $app->make(WhatsAppChannel::class));
        });
    }
}
