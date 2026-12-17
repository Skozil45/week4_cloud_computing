<?php

namespace App\Providers;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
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
        Http::macro('supabase', fn (): PendingRequest => Http::baseUrl(rtrim((string) config('services.supabase.url'), '/'))
            ->withHeaders(['apikey' => config('services.supabase.key')])
            ->withToken((string) config('services.supabase.key'))
            ->acceptJson()
            ->timeout(10));
    }
}
