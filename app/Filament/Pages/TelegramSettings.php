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
 * إعدادات بوت تيليجرام — تفعيل كامل بضغطة واحدة + حالة حقيقية من تيليجرام.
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

    /** تقرير حقيقي من تيليجرام */
    public array $status = [
        'token_ok' => false,
        'bot_name' => null,
        'username' => null,
        'webhook' => ['ok' => false, 'url' => null, 'pending' => 0, 'last_error' => null, 'has_error' => false, 'message' => '—'],
        'webhook_url_expected' => '',
        'webhook_url_matches' => false,
        'webhook_healthy' => false,
        'linked_count' => 0,
        'ready' => false,
    ];

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->form->fill([
            'bot_token' => '',
            'bot_username' => Setting::get(TelegramService::SETTING_USERNAME) ?? '',
        ]);

        $this->refreshStatus();
    }

    private function refreshStatus(): void
    {
        $service = app(TelegramService::class);
        $this->isConfigured = $service->isConfigured();
        $this->botUsername = $service->botUsername();
        $this->webhookUrl = $this->isConfigured ? $service->siteBaseUrl() . '/api/telegram/webhook' : null;
        $this->linkedCount = TelegramLink::count();

        // جلب حالة حقيقية من تيليجرام (getMe + getWebhookInfo)
        if ($this->isConfigured) {
            $this->status = $service->fullStatus();
            if (!empty($this->status['username'])) {
                $this->botUsername = $this->status['username'];
                $this->data['bot_username'] = $this->status['username'];
            }
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('بيانات البوت')
                    ->description('الصق التوكن من @BotFather — أو اضغط «تفعيل كامل» بعد لصقه.')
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
                                        ->body('اضغط «تفعيل كامل» للتحقق وتسجيل الويب هوك.')
                                        ->success()
                                        ->send();
                                }
                            }),

                        TextInput::make('bot_username')
                            ->label('اسم البوت (Username)')
                            ->placeholder('MedvionBot')
                            ->helperText('يُملأ تلقائياً من تيليجرام — يُستخدم لروابط الربط')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state) {
                                Setting::set(TelegramService::SETTING_USERNAME, $state ?: null);
                                $this->refreshStatus();
                            }),
                    ]),

                Section::make('حالة حقيقية من تيليجرام')
                    ->schema([
                        Placeholder::make('ready')
                            ->label('جاهزية الربط')
                            ->content(function (): string {
                                if (!$this->isConfigured) {
                                    return '⚠️ لم يتم إعداد التوكن بعد';
                                }
                                if (!($this->status['token_ok'] ?? false)) {
                                    return '❌ التوكن غير صالح — راجع @BotFather';
                                }
                                if (!($this->status['webhook_healthy'] ?? false)) {
                                    $err = $this->status['webhook']['last_error'] ?? null;
                                    $url = $this->status['webhook']['url'] ?? null;
                                    $msg = '⚠️ الويب هوك غير مُفعَّل — اضغط «تفعيل كامل»';
                                    if ($url) {
                                        $msg .= ' (المسجَّل: ' . $url . ')';
                                    }
                                    if ($err) {
                                        $msg .= ' — آخر خطأ: ' . $err;
                                    }
                                    return $msg;
                                }
                                return '✅ جاهز — التوكن يعمل والويب هوك مُفعَّل على ' . ($this->status['webhook_url_expected'] ?? '');
                            }),

                        Placeholder::make('details')
                            ->label('التفاصيل')
                            ->content(function (): string {
                                if (!$this->isConfigured) {
                                    return '—';
                                }
                                $wh = $this->status['webhook'] ?? [];
                                $lines = [];
                                $lines[] = 'البوت: ' . ($this->status['bot_name'] ?? '—')
                                    . ($this->botUsername ? ' (@' . $this->botUsername . ')' : '');
                                $lines[] = 'الويب هوك: ' . ($wh['message'] ?? '—');
                                if (!empty($wh['url'])) {
                                    $lines[] = 'الرابط المسجَّل: ' . $wh['url'];
                                }
                                $lines[] = 'الرابط المطلوب: ' . ($this->status['webhook_url_expected'] ?? '—');
                                if (!empty($wh['last_error'])) {
                                    $lines[] = '⚠️ آخر خطأ من تيليجرام: ' . $wh['last_error'];
                                }
                                if (!empty($wh['pending'])) {
                                    $lines[] = 'رسائل معلّقة: ' . $wh['pending'];
                                }
                                $lines[] = 'حسابات مرتبطة: ' . ($this->status['linked_count'] ?? $this->linkedCount);

                                return implode("\n", $lines);
                            }),
                    ]),
            ]);
    }

    /** تفعيل كامل: getMe + setWebhook + تحقق لحظي. */
    public function activate(): void
    {
        $this->persistTokenField();

        $result = app(TelegramService::class)->activate();
        $this->refreshStatus();

        if ($result['ok']) {
            Notification::make()
                ->title('البوت مُفعَّل ✅')
                ->body($result['message'])
                ->success()
                ->send();
            return;
        }

        Notification::make()
            ->title('فشل التفعيل')
            ->body($result['message'])
            ->danger()
            ->send();
    }

    public function testConnection(): void
    {
        $this->persistTokenField();

        $result = app(TelegramService::class)->testConnection();
        $this->refreshStatus();

        if ($result['ok']) {
            Notification::make()
                ->title('الاتصال ناجح ✅')
                ->body(($result['bot'] ?? 'البوت') . ($result['username'] ? " (@{$result['username']})" : ''))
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

    /** إعادة جلب الحالة من تيليجرام. */
    public function refresh(): void
    {
        $this->refreshStatus();
        Notification::make()->title('تم تحديث الحالة')->success()->send();
    }

    /** اختبار ذاتي: هل يستقبل موقعنا رسائل الويب هوك فعلاً؟ */
    public function selfTest(): void
    {
        if (! app(TelegramService::class)->isConfigured()) {
            Notification::make()
                ->title('التوكن مطلوب')
                ->body('أدخل توكن البوت واحفظه أولاً.')
                ->warning()
                ->send();
            return;
        }

        $result = app(TelegramService::class)->selfTestWebhook();

        Notification::make()
            ->title($result['ok'] ? 'الموقع يستقبل الرسائل ✅' : 'اختبار الاستقبال فشل')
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
