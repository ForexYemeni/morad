<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\TelegramLink;
use App\Models\TelegramLinkCode;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * خدمة ربط تيليجرام + إرسال الرسائل عبر Bot API.
 * التوكن من قاعدة البيانات (لوحة الإدارة) ثم .env.
 * الويب هوك يُسجَّل بنطاق الموقع الفعلي (وليس APP_URL الممكن أن يكون خاطئاً).
 */
class TelegramService
{
    public const SETTING_TOKEN = 'telegram_bot_token';

    public const SETTING_USERNAME = 'telegram_bot_username';

    public const SETTING_SECRET = 'telegram_webhook_secret';

    public const SETTING_WEBHOOK_URL = 'telegram_webhook_url';

    // ===== إعدادات =====

    public function botToken(): ?string
    {
        return Setting::get(self::SETTING_TOKEN) ?: config('services.telegram.token');
    }

    public function botUsername(): ?string
    {
        $name = Setting::get(self::SETTING_USERNAME);
        return $name !== null && $name !== '' ? ltrim($name, '@') : null;
    }

    public function webhookSecret(): ?string
    {
        return Setting::get(self::SETTING_SECRET) ?: config('services.telegram.webhook_secret');
    }

    public function isConfigured(): bool
    {
        return filled($this->botToken());
    }

    /**
     * رابط الويب هوك — أثناء طلب HTTP يُستخدم نطاق الموقع الفعلي
     * (مهم على Render حيث قد لا يُضبط APP_URL).
     */
    public function webhookUrl(): string
    {
        $stored = Setting::get(self::SETTING_WEBHOOK_URL);
        if (filled($stored) && ! app()->runningInConsole()) {
            // أثناء التسجيل نحدّثه — أثناء القراءة العادية نفضّل النطاق الحالي
        }

        $base = $this->siteBaseUrl();

        return $base . '/api/telegram/webhook';
    }

    /** نطاق الموقع الحالي (HTTPS على Render). */
    public function siteBaseUrl(): string
    {
        if (! app()->runningInConsole()) {
            try {
                $host = request()->getSchemeAndHttpHost();
                if (filled($host) && ! str_contains($host, 'localhost') && ! str_contains($host, '127.0.0.1')) {
                    return rtrim($host, '/');
                }
            } catch (\Throwable) {
                // fallthrough
            }
        }

        return rtrim((string) config('app.url'), '/');
    }

    public function deepLink(?string $code = null): ?string
    {
        $username = $this->botUsername();
        if (!$username) {
            return null;
        }

        $base = "https://t.me/{$username}";
        return $code ? "{$base}?start={$code}" : $base;
    }

    // ===== تحقق حقيقي من تيليجرام =====

    /** فحص التوكن عبر getMe. */
    public function testConnection(): array
    {
        $token = $this->botToken();
        if (blank($token)) {
            return ['ok' => false, 'message' => 'لم يتم إعداد توكن البوت بعد.'];
        }

        try {
            $response = Http::timeout(15)->get("https://api.telegram.org/bot{$token}/getMe");
            $ok = $response->successful() && ($response->json('ok') ?? false);

            if (!$ok) {
                return ['ok' => false, 'message' => 'التوكن غير صالح — تأكد من نسخه من @BotFather.'];
            }

            $bot = $response->json('result') ?? [];
            $username = $bot['username'] ?? null;

            if ($username) {
                Setting::set(self::SETTING_USERNAME, $username);
            }

            return [
                'ok' => true,
                'message' => 'الاتصال ناجح ✅',
                'bot' => $bot['first_name'] ?? null,
                'username' => $username,
                'id' => $bot['id'] ?? null,
            ];
        } catch (\Throwable $e) {
            Log::warning('Telegram getMe failed: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'تعذّر الاتصال بخوادم تيليجرام — حاول لاحقاً.'];
        }
    }

    /**
     * حالة الويب هوك الحقيقية من تيليجرام (getWebhookInfo).
     *
     * @return array{ok: bool, url: ?string, pending: int, last_error: ?string, last_error_date: ?int, has_error: bool}
     */
    public function getWebhookInfo(bool $forceRefresh = false): array
    {
        $token = $this->botToken();
        $empty = [
            'ok' => false,
            'url' => null,
            'pending' => 0,
            'last_error' => null,
            'last_error_date' => null,
            'has_error' => false,
            'message' => 'التوكن غير مُعد.',
        ];

        if (blank($token)) {
            return $empty;
        }

        // تخزين قصير — تيليجرام لا يحب استدعاءات كثيرة، والصفحات تُحمَّل كثيراً
        $cacheKey = 'telegram.webhook_info.' . md5($token);
        if (! $forceRefresh) {
            $cached = cache()->get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        try {
            $response = Http::timeout(15)->get("https://api.telegram.org/bot{$token}/getWebhookInfo");
            if (!$response->successful() || !($response->json('ok') ?? false)) {
                return $empty + [
                    'message' => 'تعذّر جلب حالة الويب هوك: ' . ($response->json('description') ?? 'خطأ'),
                ];
            }

            $info = $response->json('result') ?? [];
            $url = $info['url'] ?? '';
            $lastError = $info['last_error_message'] ?? null;

            $result = [
                'ok' => true,
                'url' => $url !== '' ? $url : null,
                'pending' => (int) ($info['pending_update_count'] ?? 0),
                'last_error' => $lastError,
                'last_error_date' => $info['last_error_date'] ?? null,
                'has_error' => filled($lastError),
                'message' => $url !== '' ? 'الويب هوك مسجَّل لدى تيليجرام' : 'لا يوجد ويب هوك مسجَّل',
            ];

            cache()->put($cacheKey, $result, now()->addSeconds(60));

            return $result;
        } catch (\Throwable $e) {
            Log::warning('Telegram getWebhookInfo failed: ' . $e->getMessage());
            return $empty + ['message' => 'تعذّر الاتصال بتيليجرام.'];
        }
    }

    /**
     * هل الويب هوك مُفعَّل فعلياً ويشير لنطاقنا بدون أخطاء؟
     */
    public function isWebhookHealthy(): bool
    {
        $info = $this->getWebhookInfo();
        if (!$info['ok'] || blank($info['url'])) {
            return false;
        }

        $expected = $this->siteBaseUrl() . '/api/telegram/webhook';
        $registered = rtrim((string) $info['url'], '/');

        // مقبول إذا كان مطابقاً لنطاقنا الحالي أو لنطاق مخزّن
        $matches = $registered === rtrim($expected, '/')
            || str_contains($registered, parse_url($expected, PHP_URL_HOST) ?: '___');

        return $matches && !$info['has_error'];
    }

    /**
     * تقرير الحالة الشامل للوحة الإدارة — كلها من تيليجرام مباشرة.
     */
    public function fullStatus(bool $forceRefresh = false): array
    {
        $tokenOk = false;
        $botName = null;
        $username = $this->botUsername();

        if ($this->isConfigured()) {
            $me = $this->testConnection();
            $tokenOk = $me['ok'];
            $botName = $me['bot'] ?? null;
            if ($tokenOk && !empty($me['username'])) {
                $username = $me['username'];
            }
        }

        $webhook = $this->getWebhookInfo($forceRefresh);
        $expectedUrl = $this->siteBaseUrl() . '/api/telegram/webhook';
        $urlMatches = $webhook['url'] !== null
            && rtrim($webhook['url'], '/') === rtrim($expectedUrl, '/');

        return [
            'token_ok' => $tokenOk,
            'bot_name' => $botName,
            'username' => $username,
            'webhook' => $webhook,
            'webhook_url_expected' => $expectedUrl,
            'webhook_url_matches' => $urlMatches,
            'webhook_healthy' => $this->isWebhookHealthy(),
            'linked_count' => TelegramLink::count(),
            'ready' => $tokenOk && $this->isWebhookHealthy(),
        ];
    }

    /**
     * تسجيل الويب هوك على النطاق الحالي — يستدعيه الأدمن من متصفحه
     * فيُستخدم نطاق الموقع الفعلي تلقائياً.
     */
    public function registerWebhook(): array
    {
        $token = $this->botToken();
        if (blank($token)) {
            return ['ok' => false, 'message' => 'أدخل توكن البوت أولاً.'];
        }

        $secret = Setting::get(self::SETTING_SECRET);
        if (blank($secret)) {
            $secret = Str::random(40);
            Setting::set(self::SETTING_SECRET, $secret);
        }

        $url = $this->siteBaseUrl() . '/api/telegram/webhook';
        Setting::set(self::SETTING_WEBHOOK_URL, $url);

        try {
            $response = Http::timeout(20)->post("https://api.telegram.org/bot{$token}/setWebhook", [
                'url' => $url,
                'secret_token' => $secret,
                'allowed_updates' => json_encode(['message']),
                'drop_pending_updates' => true,
            ]);

            $ok = $response->successful() && ($response->json('ok') ?? false);

            if (!$ok) {
                return [
                    'ok' => false,
                    'message' => 'فشل التسجيل: ' . ($response->json('description') ?? 'خطأ غير معروف')
                        . ' — الرابط: ' . $url,
                ];
            }

            // تحقق لحظي بعد التسجيل (إجباري — ألغِ الكاش)
            cache()->forget('telegram.webhook_info.' . md5($token));
            $info = $this->getWebhookInfo(forceRefresh: true);
            $healthy = $info['url'] !== null && rtrim($info['url'], '/') === rtrim($url, '/');

            return [
                'ok' => true,
                'message' => $healthy
                    ? 'تم التسجيل والتحقق ✅ — الرابط: ' . $url
                    : 'سُجِّل لكن التحقق لم يؤكد الرابط — حاول مرة أخرى.',
                'url' => $url,
                'verified' => $healthy,
            ];
        } catch (\Throwable $e) {
            Log::warning('Telegram setWebhook failed: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'تعذّر الوصول لتيليجرام — حاول لاحقاً.'];
        }
    }

    /**
     * تفعيل كامل بضغطة واحدة: getMe + حفظ اسم البوت + setWebhook + تحقق.
     */
    public function activate(): array
    {
        $me = $this->testConnection();
        if (!$me['ok']) {
            return ['ok' => false, 'step' => 'token', 'message' => $me['message']];
        }

        $hook = $this->registerWebhook();
        if (!$hook['ok']) {
            return ['ok' => false, 'step' => 'webhook', 'message' => $hook['message']];
        }

        $status = $this->fullStatus(forceRefresh: true);
        $selfTest = $this->selfTestWebhook();

        $message = $selfTest['ok']
            ? 'البوت مُفعَّل بالكامل ✅ — اختبار الاستقبال ناجح. جرّب /start في البوت.'
            : 'سُجِّل الويب هوك لكن اختبار الاستقبال فشل: ' . $selfTest['message'];

        return [
            'ok' => true,
            'message' => $message,
            'self_test' => $selfTest,
            'status' => $status,
        ];
    }

    // ===== ربط =====

    public function linkByCode(string $code, string $chatId, ?string $username = null): array
    {
        $linkCode = TelegramLinkCode::where('code', $code)->first();

        if (!$linkCode || !$linkCode->isUsable()) {
            return ['success' => false, 'message' => 'الكود غير صالح أو منتهي الصلاحية.'];
        }

        TelegramLink::where('telegram_chat_id', $chatId)->delete();

        TelegramLink::create([
            'user_id' => $linkCode->user_id,
            'telegram_chat_id' => $chatId,
            'telegram_username' => $username,
            'linked_at' => now(),
        ]);

        $linkCode->update(['used_at' => now()]);

        return [
            'success' => true,
            'message' => 'تم ربط الحساب بنجاح ✅',
            'user' => $linkCode->user,
        ];
    }

    public function unlink(int $userId): void
    {
        TelegramLink::where('user_id', $userId)->delete();
    }

    public function isLinked(User $user): bool
    {
        return TelegramLink::where('user_id', $user->id)->exists();
    }

    public function sendMessage(string $chatId, string $text, ?array $buttons = null): bool
    {
        $token = $this->botToken();

        if (blank($token)) {
            Log::info('Telegram token not configured — message skipped.', ['chat_id' => $chatId]);
            return false;
        }

        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
        ];

        if ($buttons) {
            $payload['reply_markup'] = json_encode([
                'inline_keyboard' => $buttons,
            ], JSON_UNESCAPED_UNICODE);
        }

        try {
            $response = Http::timeout(10)
                ->post("https://api.telegram.org/bot{$token}/sendMessage", $payload);

            $ok = $response->successful() && ($response->json('ok') ?? false);
            if (!$ok) {
                Log::warning('Telegram sendMessage failed', [
                    'chat_id' => $chatId,
                    'description' => $response->json('description'),
                ]);
            }
            return $ok;
        } catch (\Throwable $e) {
            Log::warning('Telegram send failed: ' . $e->getMessage());
            return false;
        }
    }

    public function notifyUser(User $user, string $text): bool
    {
        $link = TelegramLink::where('user_id', $user->id)->first();

        if (!$link) {
            return false;
        }

        return $this->sendMessage($link->telegram_chat_id, $text);
    }

    /** حماية HTML لتيليجرام — أي رمز خاص في الاسم يُفشل إرسال الرسالة. */
    public function escapeHtml(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * اختبار ذاتي حقيقي للويب هوك.
     *
     * على الاستضافة (Render + php artisan serve بخيط واحد) الطلب للرابط العام
     * من داخل الطلب نفسه يسبب deadlock (cURL error 28) — لذلك نضرب
     * 127.0.0.1:$PORT أولاً (مع عمال متعددين) ثم نرجع للرابط العام كخطة ب.
     */
    public function selfTestWebhook(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'التوكن غير مُعد.'];
        }

        $url = $this->webhookUrl();
        $secret = $this->webhookSecret();
        $headers = filled($secret) ? ['X-Telegram-Bot-Api-Secret-Token' => $secret] : [];
        $payload = ['update_id' => -1, 'test' => 1];

        // قائمة الأهداف: محلي أولاً خارج وضع الاختبارات (Http::fake يغطي الرابط العام)
        $targets = [];
        if (! app()->runningUnitTests()) {
            $port = (int) (env('PORT') ?: 10000);
            $targets[] = "http://127.0.0.1:{$port}/api/telegram/webhook";
        }
        $targets[] = $url;

        $lastError = null;

        foreach (array_values(array_unique($targets)) as $target) {
            try {
                $pending = Http::timeout(8)
                    ->withHeaders($headers)
                    ->post($target, $payload);

                $status = $pending->status();

                if ($status === 403) {
                    return [
                        'ok' => false,
                        'message' => 'الموقع رفض الويب هوك (403) — تحقق من السر (secret) ثم اضغط «تفعيل كامل» مجدداً.',
                    ];
                }

                if ($status !== 200) {
                    $lastError = "HTTP {$status} عبر {$target}";
                    continue;
                }

                $body = $pending->json();
                if (is_array($body) && ($body['ok'] ?? false) === true) {
                    return [
                        'ok' => true,
                        'message' => 'الموقع يستقبل رسائل تيليجرام فعلاً ✅ — جرّب إرسال /start للبوت الآن.',
                        'url' => $url,
                        'via' => $target,
                    ];
                }

                $lastError = "ردّ 200 بدون تأكيد عبر {$target}";
            } catch (\Throwable $e) {
                Log::warning('Telegram webhook self-test failed', [
                    'target' => $target,
                    'error' => $e->getMessage(),
                ]);
                $lastError = $e->getMessage();
            }
        }

        return [
            'ok' => false,
            'message' => 'تعذّر الوصول لرابط الويب هوك: ' . ($lastError ?? 'خطأ غير معروف'),
        ];
    }

    public function welcomeText(?User $user): string
    {
        if ($user) {
            $name = $this->escapeHtml($user->name);

            return "👋 <b>أهلاً بك يا {$name}</b>\n"
                . "تم ربط حسابك في <b>Medvion</b> بنجاح ✅\n\n"
                . "الأوامر المتاحة:\n"
                . "📚 /courses — دوراتي\n"
                . "📈 /progress — نسبة إنجازي\n"
                . "📝 /exams — اختباراتي\n"
                . "❓ /help — المساعدة\n"
                . "🔓 /unlink — إلغاء الربط";
        }

        return "👋 <b>أهلاً بك في بوت Medvion</b>\n\n"
            . "لربط حسابك:\n"
            . "1️⃣ سجّل الدخول على الموقع\n"
            . "2️⃣ افتح صفحة «ربط تيليجرام» واحصل على كود\n"
            . "3️⃣ أرسل الكود هنا (6 أرقام)\n\n"
            . "أو أرسل: /start 123456";
    }
}
