<?php

namespace App\Http\Controllers;

use App\Models\LessonAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * تقديم ملفات الدروس التعليمية بشكل محمي.
 * لا روابط عامة — يجب التحقق من صلاحية المستخدم أولاً.
 */
class LessonAttachmentController extends Controller
{
    public function show(Request $request, LessonAttachment $attachment): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $lesson = $attachment->lesson;
        $course = $lesson?->module?->course;
        abort_unless($course !== null, 404);

        abort_unless($this->userCanAccess($user, $lesson, $course), 403,
            'ليس لديك صلاحية للوصول إلى هذا الملف.');

        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)
            ->download($attachment->path, $attachment->original_name);
    }

    private function userCanAccess($user, $lesson, $course): bool
    {
        // المدير والمدرب المسؤول
        if ($user->isAdmin()) {
            return true;
        }

        if ($course->instructor_id === $user->id) {
            return true;
        }

        // الطالب: درس مجاني دائماً، أو لديه تسجيل مقبول/مكتمل
        if ($lesson->is_free) {
            return true;
        }

        return $user->enrollments()
            ->where('course_id', $course->id)
            ->whereIn('status', ['approved', 'completed'])
            ->exists();
    }
}
