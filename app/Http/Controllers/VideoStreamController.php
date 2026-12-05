<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * بث فيديو الدروس المحمي — فحص صلاحيات + دعم Range للتنقل داخل الفيديو.
 * الروابط الموقّعة تنتهي صلاحيتها تلقائياً (حماية من المشاركة).
 */
class VideoStreamController extends Controller
{
    /**
     * هل يمكن للمستخدم مشاهدة هذا الدرس؟
     */
    public function canView(Request $request, Lesson $lesson): bool
    {
        $user = $request->user();
        if (!$user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $course = $lesson->module?->course;
        if (!$course) {
            return false;
        }

        // الدروس المجانية متاحة للمسجلين في اللوحة
        if ($lesson->is_free) {
            return $user->isStudent() || $user->isInstructor() || $user->isAdmin();
        }

        // درس مدفوع: يتطلب اعتماد التحاق
        $enrolled = $user->enrollments()
            ->where('course_id', $course->id)
            ->whereIn('status', ['approved', 'completed'])
            ->exists();

        // مدرب الدورة يصل دائماً
        if ($user->id === $course->instructor_id) {
            return true;
        }

        return $enrolled;
    }

    /**
     * توليد رابط بث موقّع صالح (ساعتان افتراضياً).
     */
    public function signedUrl(Lesson $lesson, ?int $expiresInHours = 2): string
    {
        return URL::temporarySignedRoute(
            'lessons.video',
            now()->addHours($expiresInHours),
            ['lesson' => $lesson->id]
        );
    }

    /**
     * البث الفعلي — يدعم Range للتنقل (seek).
     */
    public function stream(Request $request, Lesson $lesson)
    {
        abort_unless($lesson->video_url, 404, 'لا يوجد فيديو لهذا الدرس.');

        // زائر → توجيه لتسجيل الدخول
        if (!$request->user()) {
            return redirect()->guest(route('login'));
        }

        abort_unless($this->canView($request, $lesson), 403, 'غير مصرح بمشاهدة هذا الدرس.');

        $videoUrl = $lesson->video_url;

        // فيديو خارجي (يوتيوب/خارجي) — توجيه بفحص الصلاحية فقط
        if (preg_match('#^https?://#i', $videoUrl)) {
            return redirect()->away($videoUrl);
        }

        // ملف محلي في التخزين الخاص
        $disk = config('filesystems.default', 'local');
        $path = ltrim($videoUrl, '/');

        // يقبل مسارات storage/app أو الأسماء النسبية
        $fullPath = Storage::disk($disk)->path($path);
        if (!is_file($fullPath)) {
            // جرّب كمسار مطلق نسبي
            $alt = storage_path('app/' . $path);
            if (is_file($alt)) {
                $fullPath = $alt;
            } else {
                abort(404, 'ملف الفيديو غير موجود.');
            }
        }

        $size = filesize($fullPath);
        $mime = mime_content_type($fullPath) ?: 'video/mp4';
        $start = 0;
        $end = $size - 1;

        $range = $request->header('Range');

        if ($range && preg_match('/bytes=(\\d*)-(\\d*)/', $range, $matches)) {
            if ($matches[1] !== '') {
                $start = (int) $matches[1];
            }
            if ($matches[2] !== '') {
                $end = (int) $matches[2];
            }
            if ($start > $end || $start >= $size) {
                return response('', 416, [
                    'Content-Range' => "bytes */{$size}",
                ]);
            }
        }

        $length = $end - $start + 1;

        $response = response()->stream(function () use ($fullPath, $start, $length) {
            $handle = fopen($fullPath, 'rb');
            if ($handle === false) {
                return;
            }
            fseek($handle, $start);
            $remaining = $length;
            while ($remaining > 0 && !feof($handle)) {
                $chunk = fread($handle, min(8192, $remaining));
                if ($chunk === false) {
                    break;
                }
                echo $chunk;
                $remaining -= strlen($chunk);
                flush();
            }
            fclose($handle);
        }, $range ? 206 : 200, [
            'Content-Type' => $mime,
            'Content-Length' => $length,
            'Accept-Ranges' => 'bytes',
            'Content-Range' => $range ? "bytes {$start}-{$end}/{$size}" : null,
            // حماية من التخزين والمشاركة
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Content-Disposition' => 'inline',
        ]);

        // إزالة الترويسة الفارغة
        if (!$range) {
            $response->headers->remove('Content-Range');
        }

        return $response;
    }
}
