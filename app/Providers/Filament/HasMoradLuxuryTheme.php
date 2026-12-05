<?php

namespace App\Providers\Filament;

use Filament\Panel;
use Filament\View\PanelsRenderHook;

/**
 * هوية التصميم الفاخرة الموحدة للوحات (Medvion).
 * تُحمّل الخطوط + ملف CSS الفاخر عبر render hooks.
 */
trait HasMoradLuxuryTheme
{
    protected function applyMoradLuxuryTheme(Panel $panel): Panel
    {
        $cssPath = public_path('css/medvion.css');
        $version = is_file($cssPath) ? md5_file($cssPath) : '1';

        // خطوط Tajawal
        $panel->renderHook(
            PanelsRenderHook::HEAD_START,
            fn (): string => implode("\n", [
                '<link rel="preconnect" href="https://fonts.googleapis.com">',
                '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>',
                '<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">',
            ]),
        );

        // نظام الهوية الفاخر (Medvion — أزرق/teal طبي)
        $panel->renderHook(
            PanelsRenderHook::STYLES_AFTER,
            fn (): string => '<link rel="stylesheet" href="' . asset('css/medvion.css') . '?v=' . $version . '">',
        );

        // شريط ذهبي علوي رفيع
        $panel->renderHook(
            PanelsRenderHook::BODY_START,
            fn (): string => '<div style="position:fixed;top:0;left:0;right:0;height:3px;z-index:9999;background:linear-gradient(90deg,#2563eb,#14b8a6,#2563eb);opacity:.9"></div>',
        );

        return $panel;
    }
}
