<?php

namespace App\Providers;

use App\Payments\CmiGateway;
use App\Payments\FakeGateway;
use App\Payments\PaymentGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Translatable\Facades\Translatable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Moyen de paiement en ligne choisi par variable d'environnement (cmi ou fake).
        $this->app->bind(PaymentGateway::class, fn () => config('deuxmers.payment.gateway') === 'cmi'
            ? new CmiGateway
            : new FakeGateway);
    }

    public function boot(): void
    {
        // Champs traduits : si la langue de l'utilisateur manque, on affiche le français.
        Translatable::fallback(fallbackLocale: config('deuxmers.default_locale'), fallbackAny: true);

        // Limites de requêtes : connexion, OTP, chat et envois de fichiers (section 12.3).
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('otp', fn (Request $request) => Limit::perMinute(5)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('chat', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
    }
}
