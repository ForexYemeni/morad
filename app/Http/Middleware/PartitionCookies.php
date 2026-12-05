<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * إضافة سمة Partitioned للكوكيز (CHIPS)
 * حتى تعمل الجلسات داخل الإطارات المضمَّنة (iframe previews)
 * في المتصفحات التي تحظر الكوكيز التابعة.
 */
class PartitionCookies
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $cookies = $response->headers->all('set-cookie');

        if (empty($cookies)) {
            return $response;
        }

        $response->headers->remove('set-cookie');

        foreach ($cookies as $cookie) {
            if (! preg_match('/partitioned/i', $cookie)) {
                $cookie .= '; Partitioned';
            }

            $response->headers->set('Set-Cookie', $cookie, false);
        }

        return $response;
    }
}
