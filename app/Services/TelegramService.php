<?php

namespace App\Services;

use App\Models\TelegramLink;
use App\Models\TelegramLinkCode;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * خدمة ربط تيليجرام + إرسال الرسائل عبر Bot API.
 */
class TelegramService
{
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

    /**
     * إزالة ربط.
     */
    public function unlink(int $userId): void
    {
        TelegramLink::where('user_id', $userId)->delete();
    }

    /**
     * هل المستخدم مرتبط؟
     */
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
        $token = config('services.telegram.token');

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

    /**
     * إرسال إشعار لمستخدم مرتبط (إن وُجد).
     */
    public function notifyUser(User $user, string $text): bool
    {
        $link = TelegramLink::where('user_id', $user->id)->first();

        if (!$link) {
            return false;
        }

        return $this->sendMessage($link->telegram_chat_id, $text);
    }

    /**
     * محتوى الرد الترحيبي + حالة الربط.
     */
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

        return "أهلاً بك في بوت منصة مرابط 👋\n\n"
            . "لربط حسابك:\n"
            . "1️⃣ سجّل الدخول على الموقع\n"
            . "2️⃣ افتح صفحة «ربط تيليجرام» واحصل على كود\n"
            . "3️⃣ أرسل الكود هنا\n\n"
            . "أو أرسل: /start 123456";
    }
}
