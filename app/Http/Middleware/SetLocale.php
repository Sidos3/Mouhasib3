<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\App;

class SetLocale
{
    public const LANGUES = ['fr', 'ar'];

    /** Langue choisie (cookie), sinon celle du navigateur, sinon le français. */
    public function handle($request, Closure $next)
    {
        $langue = $request->cookie('locale');

        App::setLocale(in_array($langue, self::LANGUES, true)
            ? $langue
            : $request->getPreferredLanguage(self::LANGUES));

        return $next($request);
    }
}
