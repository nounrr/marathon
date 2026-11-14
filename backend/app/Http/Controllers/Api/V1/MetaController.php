<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\App;

class MetaController extends Controller
{
    /**
     * Vérifie que l'API répond.
     *
     * @unauthenticated
     */
    public function ping(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'message' => __('app.ping'),
            'locale' => App::getLocale(),
            'time' => now()->toIso8601String(),
        ]);
    }

    /**
     * Configuration publique lue par l'application mobile au démarrage.
     *
     * @unauthenticated
     */
    public function config(): JsonResponse
    {
        return response()->json([
            'data' => [
                'name' => __('app.name'),
                'locales' => config('deuxmers.locales'),
                'rtl_locales' => config('deuxmers.rtl_locales'),
                'default_locale' => config('deuxmers.default_locale'),
                'timezone' => config('deuxmers.timezone'),
                'currency' => config('deuxmers.currency'),
                'reverb' => [
                    'key' => config('broadcasting.connections.reverb.key'),
                    'host' => config('broadcasting.connections.reverb.options.host'),
                    'port' => (int) config('broadcasting.connections.reverb.options.port'),
                    'scheme' => config('broadcasting.connections.reverb.options.scheme'),
                ],
            ],
        ]);
    }
}
