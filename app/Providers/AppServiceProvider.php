<?php

namespace App\Providers;

use App\Support\Tenant;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Tenant::class);
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        if ($p = config('app.trusted_proxies')) {
            TrustProxies::at($p === '*' ? '*' : array_map('trim', explode(',', $p)));
        }
        ResetPassword::toMailUsing(fn ($user, string $token) => (new MailMessage)
            ->subject('Tukar kata laluan '.config('app.name'))->greeting("Hai {$user->name}")
            ->line('Tekan butang di bawah untuk buat kata laluan baru. Pautan ni tamat dalam masa sejam.')
            ->action('Tukar kata laluan', route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->line('Kalau kau tak minta tukar, abaikan sahaja e-mel ni.')->salutation(config('app.name')));
        Gate::define('admin', fn ($user) => $user->isAdmin());
        RateLimiter::for('masuk', fn (Request $r) => [
            Limit::perMinute(6)->by(Str::lower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perMinute(30)->by($r->ip()),
        ]);
        RateLimiter::for('daftar', fn (Request $r) => Limit::perHour(10)->by($r->ip()));
        RateLimiter::for('kaunter', fn (Request $r) => Limit::perMinute(60)->by((string) $r->route('kiosk')));
    }
}
