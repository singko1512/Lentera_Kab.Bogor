<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use App\Mail\Transport\BrevoTransport;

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
        // Wajibkan HTTPS jika berada di production, konfigurasi HTTPS aktif, atau mendeteksi reverse proxy SSL
        if (app()->environment('production') 
            || env('FORCE_HTTPS', false) 
            || str_starts_with((string) config('app.url'), 'https://')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
            || (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')) {
            URL::forceScheme('https');
        }

        Mail::extend('brevo', function (array $config = []) {
            $key = $config['key'] ?? config('services.brevo.key') ?? env('BREVO_API_KEY');
            return new BrevoTransport((string) $key);
        });

        // Blade directive untuk menyisipkan atribut nonce CSP: @nonce
        \Illuminate\Support\Facades\Blade::directive('nonce', function () {
            return 'nonce="<?php echo app()->has(\'csp_nonce\') ? e(app(\'csp_nonce\')) : \'\'; ?>"';
        });
    }
}
