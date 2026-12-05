<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * منع تخزين صفحات المصادقة في كاش المتصفح
 * (يمنع ظهور صفحة دخول قديمة بعد تسجيل الخروج).
 */
class NoCacheAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $path = $request->path();

        $isAuthPage = $path === 'login'
            || $path === 'logout'
            || $path === 'register'
            || $path === 'dashboard'
            || str_contains($path, 'password')
            || $response->isRedirection();

        if ($isAuthPage) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }
}
