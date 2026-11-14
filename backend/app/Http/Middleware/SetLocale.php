<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Choisit la langue de la réponse API : le header Accept-Language d'abord,
 * sinon la langue du profil, sinon le français.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var list<string> $supported */
        $supported = config('deuxmers.locales');

        $locale = $request->hasHeader('Accept-Language')
            ? $request->getPreferredLanguage($supported)
            : null;

        // getPreferredLanguage() renvoie la première langue supportée quand
        // rien ne correspond : on ne garde que les vraies correspondances.
        if ($locale !== null && ! $this->headerMentions($request, $locale)) {
            $locale = null;
        }

        $locale ??= $request->user()?->locale;

        if (! in_array($locale, $supported, true)) {
            $locale = config('deuxmers.default_locale');
        }

        App::setLocale($locale);

        $response = $next($request);
        $response->headers->set('Content-Language', $locale);

        return $response;
    }

    private function headerMentions(Request $request, string $locale): bool
    {
        foreach ($request->getLanguages() as $language) {
            if (strtolower(strtok($language, '_')) === $locale) {
                return true;
            }
        }

        return false;
    }
}
