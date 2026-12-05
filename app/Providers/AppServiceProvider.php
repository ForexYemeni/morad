<?php

namespace App\Providers;

use App\Http\Responses\MainLoginLogoutResponse;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as LogoutResponseContract;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // تسجيل الخروج من لوحات Filament الثلاث → الصفحة الرئيسية /login
        // (يُسجَّل بعد FilamentServiceProvider فيحل محل افتراضي LogoutResponse)
        $this->app->bind(LogoutResponseContract::class, MainLoginLogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
