<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // الثقة بالبروكسي خلف المعاينة (لتطبيق HTTPS وكوكيز Secure)
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'active' => EnsureUserIsActive::class,
        ]);

        // تطبيق فحص الحساب المفعل على كل المسارات المحمية
        $middleware->web(append: [
            EnsureUserIsActive::class,
            \App\Http\Middleware\NoCacheAuth::class,
        ]);

        // كوكيز مقسّمة (CHIPS) — وسائط عامة لأن مسارات Filament
        // لا تمر بمجموعة web. تُنفَّذ أخيراً في مسار الرد.
        $middleware->append(\App\Http\Middleware\PartitionCookies::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
