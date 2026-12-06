<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Models\TelegramLink;
use App\Services\TelegramService;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * إعدادات بوت تيليجرام — إدخال التوكن من الإدارة + فحص وتسجيل الويب هوك.
 */
class TelegramSettings extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'بوت تيليجرام';

    protected static ?string $title = 'إعدادات بوت تيليجرام';

    protected static ?string $slug = 'telegram-settings';

    protected static ?int $navigationSort = 11;

    protected string $view = 'filament.pages.telegram-settings';

    public ?array $data = [];

    public bool $isConfigured = false;

    public ?string $botUsername = null;

    public ?string $webhookUrl = null;

    public int $linkedCount = 0;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->data = [
            'bot_token' => '',
            'bot_username' => Setting::get(TelegramService::SETTING_USERNAME) ?? '',
        ];

        $this->refreshStatus();
    }

    private function refreshStatus(): void
    {
        $service = app(TelegramService::class);
        $this->isConfigured = $service->isConfigured();
        $this->botUsername = $service->botUsername();
        $this->webhookUrl = $this->isConfigured ? $service->webhookUrl() : null;
        $this->linkedCount = TelegramLink::count();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('بيانات البوت')
                    ->description('احصل على التوكن من @BotFather في تيليجرام ثم الصقه هنا.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('bot_token')
                            ->label('توكن البوت (Token)')
                            ->password()
                            ->revealable()
                            ->placeholder($this->isConfigured ? 'محفوظ — اتركه فارغاً للإبقاء' : '123456:ABC-DEF...')
                            ->helperText('من BotFather → /newbot → نسخ التوكن')
                            ->live(onBlur: true)
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? $state : null)
                            ->afterStateUpdated(function ($state, Set $set) {
                                if (filled($state)) {
                                    Setting::set(TelegramService::SETTING_TOKEN, $state);
                                    $set('bot_token', null);
                                    $this->data['bot_token'] = null;
                                    $this->refreshStatus();
                                    Notification::make()
                                        ->title('تم حفظ التوكن')
                                        ->body('اضغط «فحص الاتصال» للتحقق ثم «تسجيل الويب هوك».')
                                        ->success()
                                        ->send();
                                }
                            }),

                        TextInput::make('bot_username')
                            ->label('اسم البوت (Username)')
                            ->placeholder('MedvionBot')
                            ->helperText('يُملأ تلقائياً بعد فحص الاتصال — يُستخدم لروابط الربط السريع')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state) {
                                Setting::set(TelegramService::SETTING_USERNAME, $state ?: null);
                                $this->refreshStatus();
                            }),
                    ]),

                Section::make('حالة التشغيل')
                    ->schema([
                        Placeholder::make('status')
                            ->label('حالة الاتصال')
                            ->content(function (): string {
                                if (!$this->isConfigured) {
                                    return '⚠️ لم يتم إعداد التوكن بعد';
                                }
                                $secret = Setting::get(TelegramService::SETTING_SECRET);
                                $hook = filled($secret) ? '✅ مُسجَّل' : '❌ غير مُسجَّل';
                                return "التوكن محفوظ · الويب هوك: {$hook} · حسابات مرتبطة: {$this->linkedCount}";
                            }),

                        Placeholder::make('webhook')
                            ->label('رابط الويب هوك')
                            ->content(fn (): string => $this->webhookUrl ?? '—'),
                    ]),
            ]);
    }

    /** فحص الاتصال بالبوت (getMe). */
    public function testConnection(): void
    {
        $this->persistTokenField();

        $result = app(TelegramService::class)->testConnection();

        if ($result['ok']) {
            $username = $result['username'] ?? null;
            if ($username) {
                $this->botUsername = $username;
                $this->data['bot_username'] = $username;
                $this->data['bot_token'] = '';
            }
            $this->refreshStatus();
            Notification::make()
                ->title('الاتصال ناجح ✅')
                ->body(($result['bot'] ?? 'البوت') . ($username ? " (@{$username})" : ''))
                ->success()
                ->send();
            return;
        }

        Notification::make()
            ->title('فشل الاتصال')
            ->body($result['message'])
            ->danger()
            ->send();
    }

    /** تسجيل الويب هوك مع تيليجرام. */
    public function registerWebhook(): void
    {
        $this->persistTokenField();

        if (!app(TelegramService::class)->isConfigured()) {
            Notification::make()
                ->title('التوكن مطلوب')
                ->body('أدخل توكن البوت واحفظه أولاً.')
                ->warning()
                ->send();
            return;
        }

        $result = app(TelegramService::class)->registerWebhook();
        $this->refreshStatus();

        Notification::make()
            ->title($result['ok'] ? 'تم التسجيل ✅' : 'فشل التسجيل')
            ->body($result['message'])
            ->{$result['ok'] ? 'success' : 'danger'}()
            ->send();
    }

    private function persistTokenField(): void
    {
        $token = $this->data['bot_token'] ?? null;
        if (filled($token)) {
            Setting::set(TelegramService::SETTING_TOKEN, $token);
            $this->data['bot_token'] = '';
            $this->refreshStatus();
        }
    }
}
