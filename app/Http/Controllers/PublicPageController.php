<?php

namespace App\Http\Controllers;

/**
 * الصفحات العامة (السياسات / عن المنصة) — بدون مصادقة.
 */
class PublicPageController extends Controller
{
    public function about()
    {
        return view('public.about');
    }

    public function terms()
    {
        return view('public.terms');
    }

    public function privacy()
    {
        return view('public.privacy');
    }
}
