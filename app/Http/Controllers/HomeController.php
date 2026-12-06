<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * الصفحة الرئيسية — الزائر يرى الموقع، والمسجّل يُحوَّل للوحته.
     */
    public function index(Request $request): RedirectResponse|View
    {
        if ($request->user()) {
            return redirect('/'.$request->user()->role?->panelPath());
        }

        return app(PublicPageController::class)->home();
    }

    /**
     * توجيه كل دور للوحته الخاصة بعد تسجيل الدخول.
     */
    public function dashboard(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user || ! $user->role) {
            return redirect('/login');
        }

        return redirect('/'.$user->role->panelPath());
    }
}
