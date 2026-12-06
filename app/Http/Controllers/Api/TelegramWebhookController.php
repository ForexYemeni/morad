<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TelegramLink;
use App\Models\User;
use App\Services\ProgressService;
use App\Services\TelegramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Webhook بوت تيليجرام — يستقبل تحديثات تيليجرام وينفّذ الأوامر.
 * الأمان: يتحقق من secret (إن مُعد) أو من أن الطلب من تيليجرام.
 * يُعيد 200 دائماً بعد معالجة (أو فشل) حتى لا يُعيد تيليجرام المحاولة بلا نهاية.
 */
class TelegramWebhookController extends Controller
{
    public function __construct(private TelegramService $telegram)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        // التحقق من سر الويب هوك (إعدادات الإدارة ثم env)
        $secret = $this->telegram->webhookSecret();
        if (filled($secret)) {
            $provided = $request->header('X-Telegram-Bot-Api-Secret-Token', $request->input('secret'));
            if (! hash_equals($secret, (string) $provided)) {
                Log::warning('Telegram webhook rejected: invalid secret', [
                    'has_header' => $request->hasHeader('X-Telegram-Bot-Api-Secret-Token'),
                ]);
                abort(403, 'Invalid webhook secret.');
            }
        }

        $update = $request->all();
        $message = $update['message'] ?? null;

        // تسجيل كل تحديث يصل فعلياً من تيليجرام (تشخيص)
        Log::info('Telegram webhook update received', [
            'has_message' => (bool) $message,
            'chat_id' => $message['chat']['id'] ?? null,
            'text' => isset($message['message_text']) ? mb_substr((string) $message['message_text'], 0, 50) : null,
        ]);

        if (!$message) {
            return response()->json(['ok' => true]); // عزل/تعديلات أخرى تُتجاهل
        }

        $chatId = (string) ($message['chat']['id'] ?? '');
        $text = trim((string) ($message['message_text'] ?? ''));
        $username = $message['from']['username'] ?? null;

        if ($chatId === '' || $text === '') {
            return response()->json(['ok' => true]);
        }

        // أي فشل داخلي لا يُسقط الويب هوك — تيليجرام يتوقف عن إعادة الإرسال عند 500
        try {
            $this->handleCommand($chatId, $text, $username);
        } catch (\Throwable $e) {
            Log::error('Telegram webhook handler failed', [
                'exception' => $e->getMessage(),
                'file' => $e->getFile() . ':' . $e->getLine(),
                'chat_id' => $chatId,
                'text' => mb_substr($text, 0, 50),
            ]);
        }

        return response()->json(['ok' => true]);
    }

    private function handleCommand(string $chatId, string $text, ?string $username): void
    {
        // كود مُرسل وحده بدون /start — مثال: 720923
        if (preg_match('/^\d{6}$/', $text)) {
            $this->tryLink($chatId, $text, $username);
            return;
        }

        // أوامر ملتصقة: /start 123456
        $parts = preg_split('/\s+/', $text, 2);
        $cmd = strtolower($parts[0] ?? '');
        $arg = $parts[1] ?? null;

        $link = TelegramLink::where('telegram_chat_id', $chatId)->first();
        $user = $link?->user;

        switch ($cmd) {
            case '/start':
                if ($arg !== null && preg_match('/^\d{6}$/', trim($arg))) {
                    $this->tryLink($chatId, trim($arg), $username);
                    return;
                }
                $this->telegram->sendMessage($chatId, $this->telegram->welcomeText($user));
                return;

            case '/link':
                $this->telegram->sendMessage(
                    $chatId,
                    'لربط حسابك أرسل الكود المرسل من الموقع (6 أرقام).\nأو استخدم زر «فتح تيليجرام» من صفحة الربط.'
                );
                return;

            case '/unlink':
                if ($user) {
                    $this->telegram->unlink($user->id);
                    $this->telegram->sendMessage($chatId, 'تم إلغاء الربط ✅');
                } else {
                    $this->telegram->sendMessage($chatId, 'لا يوجد حساب مرتبط بهذا المحادثة.');
                }
                return;

            case '/courses':
                if (!$user) {
                    $this->telegram->sendMessage($chatId, 'حسابك غير مرتبط. أرسل الكود أو /link للبدء.');
                    return;
                }
                $this->sendCourses($chatId, $user);
                return;

            case '/progress':
                if (!$user) {
                    $this->telegram->sendMessage($chatId, 'حسابك غير مرتبط. أرسل الكود أو /link للبدء.');
                    return;
                }
                $this->sendProgress($chatId, $user);
                return;

            case '/exams':
                if (!$user) {
                    $this->telegram->sendMessage($chatId, 'حسابك غير مرتبط. أرسل الكود أو /link للبدء.');
                    return;
                }
                $this->sendExams($chatId, $user);
                return;

            case '/help':
                $this->telegram->sendMessage($chatId, $this->telegram->welcomeText($user));
                return;

            default:
                if (str_starts_with($cmd, '/')) {
                    $this->telegram->sendMessage($chatId, 'أمر غير معروف. جرّب /help');
                } else {
                    // نص عادي (وليست صورة/ملصقاً) — لا نتجاهله بصمت
                    $this->telegram->sendMessage(
                        $chatId,
                        'اكتب /help لعرض الأوامر، أو أرسل كود الربط (6 أرقام).'
                    );
                }
        }
    }

    /** محاولة ربط بالكود مع رد واضح دائماً. */
    private function tryLink(string $chatId, string $code, ?string $username): void
    {
        $result = $this->telegram->linkByCode($code, $chatId, $username);
        $this->telegram->sendMessage($chatId, $result['message']);

        if ($result['success']) {
            $this->telegram->sendMessage($chatId, $this->telegram->welcomeText($result['user'] ?? null));
        }
    }

    private function sendCourses(string $chatId, User $user): void
    {
        $enrollments = $user->enrollments()
            ->with('course')
            ->whereIn('status', ['approved', 'completed'])
            ->get();

        if ($enrollments->isEmpty()) {
            $this->telegram->sendMessage($chatId, 'لا توجد دورات مسجّل فيها حالياً.');
            return;
        }

        $lines = ["📚 <b>دوراتي</b> ({$enrollments->count()}):\n"];
        foreach ($enrollments as $e) {
            $progress = app(ProgressService::class)->percentFor($user, $e->course);
            $title = $this->telegram->escapeHtml((string) $e->course->title);
            $lines[] = "• {$title} — <b>{$progress}%</b>";
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines));
    }

    private function sendProgress(string $chatId, User $user): void
    {
        $enrollments = $user->enrollments()
            ->with('course')
            ->whereIn('status', ['approved', 'completed'])
            ->get();

        if ($enrollments->isEmpty()) {
            $this->telegram->sendMessage($chatId, 'لم تسجّل في أي دورة بعد.');
            return;
        }

        $service = app(ProgressService::class);
        $lines = ["📊 <b>نسبة إنجازي</b>:\n"];
        foreach ($enrollments as $e) {
            $p = $service->percentFor($user, $e->course);
            $filled = max(0, min(10, (int) round($p / 10)));
            $bar = str_repeat('█', $filled) . str_repeat('░', 10 - $filled);
            $title = $this->telegram->escapeHtml((string) $e->course->title);
            $lines[] = "• {$title}\n  {$bar} {$p}%";
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines));
    }

    private function sendExams(string $chatId, User $user): void
    {
        $courseIds = $user->enrollments()
            ->whereIn('status', ['approved', 'completed'])
            ->pluck('course_id');

        $exams = \App\Models\Exam::with('course')
            ->where('is_published', true)
            ->whereIn('course_id', $courseIds)
            ->get();

        if ($exams->isEmpty()) {
            $this->telegram->sendMessage($chatId, 'لا توجد اختبارات متاحة لدوراتك.');
            return;
        }

        $lines = ["📝 <b>اختباراتي</b>:\n"];
        foreach ($exams as $exam) {
            $best = $exam->attempts()
                ->where('user_id', $user->id)
                ->where('status', 'graded')
                ->max('percentage');
            $status = $best !== null ? "{$best}%" : 'لم يُجتز بعد';
            $final = $exam->is_final ? ' ⭐نهائي' : '';
            $title = $this->telegram->escapeHtml((string) $exam->title);
            $course = $this->telegram->escapeHtml((string) ($exam->course?->title ?? ''));
            $lines[] = "• {$title} ({$course}) — {$status}{$final}";
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines));
    }
}
