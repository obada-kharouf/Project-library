<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/*')) {
            $default = config('app.locale');
            app()->setLocale($request->getPreferredLanguage([$default, 'ar', 'en']) ?? $default);
        }

        return $next($request);
    }
}
