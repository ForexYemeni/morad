<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LogoutResponse as LogoutResponseContract;
use Illuminate\Http\RedirectResponse;

/**
 * تسجيل الخروج من أي حساب (إدارة/مدرب/طالب) يفتح
 * صفحة تسجيل الدخول الرئيسية /login — لا صفحة دخول كل لوحة.
 */
class MainLoginLogoutResponse implements LogoutResponseContract
{
    public function toResponse($request): RedirectResponse
    {
        return redirect()->route('login');
    }
}
