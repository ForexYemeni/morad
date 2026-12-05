<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Services\LessonAttachmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class LessonAttachmentUploadController extends Controller
{
    public function store(Request $request, Lesson $lesson, LessonAttachmentService $service)
    {
        $course = $lesson->module->course;

        Gate::authorize('manageContent', $course);

        $request->validate([
            'file' => ['required', 'file', 'max:102400'],
        ], [
            'file.required' => 'اختر ملفاً للرفع.',
            'file.max' => 'حجم الملف يتجاوز 100 ميجابايت.',
        ]);

        try {
            $attachment = $service->attach($lesson, $request->file('file'));
        } catch (ValidationException $e) {
            throw $e;
        }

        return back()->with('success', "تم رفع الملف '{$attachment->original_name}' بنجاح.");
    }

    public function destroy(Request $request, Lesson $lesson, \App\Models\LessonAttachment $attachment, LessonAttachmentService $service)
    {
        abort_unless($attachment->lesson_id === $lesson->id, 404);

        $course = $lesson->module->course;
        Gate::authorize('manageContent', $course);

        $service->delete($attachment);

        return back()->with('success', 'تم حذف الملف.');
    }
}
