<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class RedirectHomepageToProducts
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->getPathInfo() === '/' && Route::has('public.products')) {
            return redirect()->route('public.products');
        }

        return $next($request);
    }
}
