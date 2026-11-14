<?php

namespace App\Providers;

use App\Models\User;
use App\Payments\CmiGateway;
use App\Payments\FakeGateway;
use App\Payments\PaymentGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;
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

        // Journal d'activité : toute suppression faite par un admin est tracée.
        Event::listen('eloquent.deleted: *', function (string $event, array $models): void {
            $user = auth()->user();
            $model = $models[0] ?? null;

            if ($user instanceof User && $user->isAdmin() && $model instanceof Model && ! $model instanceof Activity) {
                activity('deletions')->causedBy($user)->event('deleted')
                    ->withProperties(['type' => class_basename($model), 'id' => $model->getKey()])
                    ->log('Suppression : '.class_basename($model));
            }
        });

        // Limites de requêtes : connexion, OTP, chat et envois de fichiers (section 12.3).
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('otp', fn (Request $request) => Limit::perMinute(5)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('chat', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
    }
}
