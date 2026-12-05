<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * الصفحة الرئيسية — توجيه حسب حالة تسجيل الدخول.
     */
    public function index(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return redirect('/'.$request->user()->role?->panelPath());
        }

        return redirect('/login');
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
