<?php

namespace App\Providers;

use App\Mail\GmailApiTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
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
        // 正式環境（Render）一律使用 https 網址
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // MAIL_MAILER=gmail：用 Gmail API 寄信
        Mail::extend('gmail', fn () => new GmailApiTransport(
            (string) config('services.gmail.client_id'),
            (string) config('services.gmail.client_secret'),
            (string) config('services.gmail.refresh_token'),
        ));
    }
}
