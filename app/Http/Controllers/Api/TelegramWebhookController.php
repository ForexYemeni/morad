<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TelegramLink;
use App\Models\User;
use App\Services\ExamGradingService;
use App\Services\ProgressService;
use App\Services\TelegramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Webhook بوت تيليجرام — يستقبل تحديثات تيليجرام وينفّذ الأوامر.
 * الأمان: يتحقق من secret (إن مُعد) أو من أن الطلب من تيليجرام.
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
            abort_unless(hash_equals($secret, (string) $provided), 403, 'Invalid webhook secret.');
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

        $this->handleCommand($chatId, $text, $username);

        return response()->json(['ok' => true]);
    }

    private function handleCommand(string $chatId, string $text, ?string $username): void
    {
        // أوامر ملتصقة: /start 123456
        $parts = preg_split('/\\s+/', $text, 2);
        $cmd = strtolower($parts[0] ?? '');
        $arg = $parts[1] ?? null;

        $link = TelegramLink::where('telegram_chat_id', $chatId)->first();
        $user = $link?->user;

        switch ($cmd) {
            case '/start':
                if ($arg && preg_match('/^\\d{6}$/', $arg)) {
                    $result = $this->telegram->linkByCode($arg, $chatId, $username);
                    $this->telegram->sendMessage($chatId, $result['message']);
                    if ($result['success']) {
                        $this->telegram->sendMessage($chatId, $this->telegram->welcomeText($result['user'] ?? null));
                    }
                    return;
                }
                $this->telegram->sendMessage($chatId, $this->telegram->welcomeText($user));
                return;

            case '/link':
                $this->telegram->sendMessage(
                    $chatId,
                    'لربط حسابك أرسل الكود المرسل من الموقع بعد فتح صفحة «ربط تيليجرام».\nمثال: /start 123456'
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
                    $this->telegram->sendMessage($chatId, 'حسابك غير مرتبط. أرسل /link للبدء.');
                    return;
                }
                $this->sendCourses($chatId, $user);
                return;

            case '/progress':
                if (!$user) {
                    $this->telegram->sendMessage($chatId, 'حسابك غير مرتبط. أرسل /link للبدء.');
                    return;
                }
                $this->sendProgress($chatId, $user);
                return;

            case '/exams':
                if (!$user) {
                    $this->telegram->sendMessage($chatId, 'حسابك غير مرتبط. أرسل /link للبدء.');
                    return;
                }
                $this->sendExams($chatId, $user);
                return;

            case '/help':
                $this->telegram->sendMessage($chatId, $this->telegram->welcomeText($user));
                return;

            default:
                // أمر غير معروف — تجاهل بصمت إلا إذا كان يبدأ بـ /
                if (str_starts_with($cmd, '/')) {
                    $this->telegram->sendMessage($chatId, 'أمر غير معروف. جرّب /help');
                }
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
            $lines[] = "• {$e->course->title} — <b>{$progress}%</b>";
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
            $bar = str_repeat('█', (int) round($p / 10)) . str_repeat('░', 10 - (int) round($p / 10));
            $lines[] = "• {$e->course->title}\n  {$bar} {$p}%";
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
            $status = $best !== null ? "{$best}%" : 'لم يُ attempting';
            $final = $exam->is_final ? ' ⭐نهائي' : '';
            $lines[] = "• {$exam->title} ({$exam->course?->title}) — {$status}{$final}";
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines));
    }
}
