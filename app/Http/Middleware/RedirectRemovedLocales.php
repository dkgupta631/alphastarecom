<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Old language URLs keep working:
 * - a removed language (/kh/products) goes to the same page in the default language (/products);
 * - a moved language (/ar/products) goes to its new prefix (/ae/products).
 */
class RedirectRemovedLocales
{
    /** Old URL prefix => new prefix ('' = the default language, which has no prefix). */
    protected const REDIRECTS = ['kh' => '', 'ar' => 'ae'];

    public function handle(Request $request, Closure $next): Response
    {
        $first = (string) $request->segment(1);

        if (array_key_exists($first, self::REDIRECTS) && $request->isMethodSafe()) {
            $path = trim(self::REDIRECTS[$first].'/'.ltrim(substr($request->path(), strlen($first)), '/'), '/');
            $query = $request->getQueryString();

            return redirect()->to('/'.$path.($query ? '?'.$query : ''), 301);
        }

        return $next($request);
    }
}
