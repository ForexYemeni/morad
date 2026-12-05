<?php

namespace App\Filament\Student\Pages;

use App\Models\TelegramLink;
use App\Models\TelegramLinkCode;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * ربط حساب تيليجرام — توليد كود وإظهار حالة الربط.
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

        // كود ساري غير مستخدم؟
        $active = TelegramLinkCode::where('user_id', $user->id)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        $this->linkCode = $active?->code;
        $this->codeExpiresAt = $active?->expires_at?->format('H:i');
    }

    public function generateCode(): void
    {
        $code = TelegramLinkCode::generateFor(Auth::user());
        $this->linkCode = $code->code;
        $this->codeExpiresAt = $code->expires_at->format('H:i');

        Notification::make()
            ->title('تم توليد الكود')
            ->body("أرسل الكود {$code->code} للبوت خلال 15 دقيقة.")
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
