<?php

namespace App\Filament\Student\Pages;

use App\Models\TelegramLink;
use App\Models\TelegramLinkCode;
use App\Services\TelegramService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * ربط حساب تيليجرام — توليد كود ورابط عميق وإظهار حالة الربط.
 */
class TelegramLinkPage extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'ربط تيليجرام';

    protected static ?string $title = 'ربط حساب تيليجرام';

    protected static ?string $slug = 'telegram-link';

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.student.telegram-link';

    public ?string $linkCode = null;

    public ?string $codeExpiresAt = null;

    public bool $isLinked = false;

    public ?string $linkedUsername = null;

    public bool $botConfigured = false;

    public ?string $botUsername = null;

    public ?string $deepLink = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isStudent(), 403);
        $this->refreshState();
    }

    private function refreshState(): void
    {
        $user = Auth::user();
        $link = TelegramLink::where('user_id', $user->id)->first();
        $this->isLinked = $link !== null;
        $this->linkedUsername = $link?->telegram_username;

        $service = app(TelegramService::class);
        $this->botConfigured = $service->isConfigured();
        $this->botUsername = $service->botUsername();

        // كود ساري غير مستخدم؟
        $active = TelegramLinkCode::where('user_id', $user->id)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        $this->linkCode = $active?->code;
        $this->codeExpiresAt = $active?->expires_at?->format('H:i');
        $this->deepLink = $this->linkCode ? $service->deepLink($this->linkCode) : $service->deepLink();
    }

    public function generateCode(): void
    {
        if (!app(TelegramService::class)->isConfigured()) {
            Notification::make()
                ->title('البوت غير مُفعَّل')
                ->body('تتم إعدادات البوت من حساب الإدارة — عُد لاحقاً.')
                ->warning()
                ->send();
            return;
        }

        $code = TelegramLinkCode::generateFor(Auth::user());
        $this->linkCode = $code->code;
        $this->codeExpiresAt = $code->expires_at->format('H:i');
        $this->deepLink = app(TelegramService::class)->deepLink($code->code);

        Notification::make()
            ->title('تم توليد الكود')
            ->body($this->deepLink
                ? 'اضغط «فتح تيليجرام» لإرسال الكود تلقائياً.'
                : "أرسل الكود {$code->code} للبوت خلال 15 دقيقة.")
            ->success()
            ->send();
    }

    public function unlink(): void
    {
        TelegramLink::where('user_id', Auth::id())->delete();
        $this->refreshState();

        Notification::make()
            ->title('تم إلغاء الربط')
            ->success()
            ->send();
    }
}
