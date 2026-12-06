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
 * التوكن يُقرأ من إعدادات قاعدة البيانات (لوحة الإدارة) ثم .env كfallback.
 */
class TelegramService
{
    public const SETTING_TOKEN = 'telegram_bot_token';

    public const SETTING_USERNAME = 'telegram_bot_username';

    public const SETTING_SECRET = 'telegram_webhook_secret';

    // ===== إعدادات (DB ثم env) =====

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

    public function webhookUrl(): string
    {
        return rtrim(config('app.url'), '/') . '/api/telegram/webhook';
    }

    /** رابط فتح البوت مع كود مرفق (Deep Link). */
    public function deepLink(?string $code = null): ?string
    {
        $username = $this->botUsername();
        if (!$username) {
            return null;
        }

        $base = "https://t.me/{$username}";
        return $code ? "{$base}?start={$code}" : $base;
    }

    /** فحص الاتصال بالتوكن عبر getMe. */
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

            // حفظ اسم البوت تلقائياً لروابط Deep Link
            if ($username) {
                Setting::set(self::SETTING_USERNAME, $username);
            }

            return [
                'ok' => true,
                'message' => 'الاتصال ناجح ✅',
                'bot' => $bot['first_name'] ?? null,
                'username' => $username,
            ];
        } catch (\Throwable $e) {
            Log::warning('Telegram getMe failed: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'تعذّر الاتصال بخوادم تيليجرام — حاول لاحقاً.'];
        }
    }

    /** تسجيل الويب هوك مع تيليجرام (ضروري لاستقبال رسائل الربط). */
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

        try {
            $response = Http::timeout(20)->post("https://api.telegram.org/bot{$token}/setWebhook", [
                'url' => $this->webhookUrl(),
                'secret_token' => $secret,
                'allowed_updates' => json_encode(['message']),
            ]);

            $ok = $response->successful() && ($response->json('ok') ?? false);

            return $ok
                ? ['ok' => true, 'message' => 'تم تسجيل الويب هوك بنجاح ✅']
                : [
                    'ok' => false,
                    'message' => 'فشل التسجيل: ' . ($response->json('description') ?? 'خطأ غير معروف'),
                ];
        } catch (\Throwable $e) {
            Log::warning('Telegram setWebhook failed: ' . $e->getMessage());
            return ['ok' => false, 'message' => 'تعذّر الوصول لتيليجرام — حاول لاحقاً.'];
        }
    }

    // ===== ربط =====

    /**
     * ربط حساب تيليجرام بكود.
     *
     * @return array{success: bool, message: string, user?: User}
     */
    public function linkByCode(string $code, string $chatId, ?string $username = null): array
    {
        $linkCode = TelegramLinkCode::where('code', $code)->first();

        if (!$linkCode || !$linkCode->isUsable()) {
            return ['success' => false, 'message' => 'الكود غير صالح أو منتهي الصلاحية.'];
        }

        // ربط واحد لحساب تيليجرام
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

    /**
     * إرسال رسالة نصية عبر بوت تيليجرام.
     * يفشل بصمت (Log) إذا لم يوجد توكن أو تعذّر الإرسال — لا يكسر التطبيق.
     */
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

            return $response->successful() && ($response->json('ok') ?? false);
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

    public function welcomeText(?User $user): string
    {
        if ($user) {
            return "أهلاً بك يا <b>{$user->name}</b> 👋\n"
                . "حسابك مرتبط بالمنصة بنجاح.\n\n"
                . "الأوامر المتاحة:\n"
                . "/courses — دوراتي\n"
                . "/progress — نسبة إنجازي\n"
                . "/exams — اختباراتي\n"
                . "/help — المساعدة";
        }

        return "أهلاً بك في بوت Medvion 👋\n\n"
            . "لربط حسابك:\n"
            . "1️⃣ سجّل الدخول على الموقع\n"
            . "2️⃣ افتح صفحة «ربط تيليجرام» واحصل على كود\n"
            . "3️⃣ أرسل الكود هنا\n\n"
            . "أو أرسل: /start 123456";
    }
}
