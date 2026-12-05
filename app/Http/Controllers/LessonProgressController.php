<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Services\ProgressService;
use Illuminate\Http\Request;

class LessonProgressController extends Controller
{
    /**
     * تسجيل مشاهدة الدرس (آخر نشاط).
     */
    public function view(Request $request, Lesson $lesson, ProgressService $service)
    {
        $service->recordView($request->user(), $lesson);

        return back()->with('success', 'تم تسجيل المشاهدة.');
    }

    /**
     * تعليم الدرس كمكتمل.
     */
    public function complete(Request $request, Lesson $lesson, ProgressService $service)
    {
        $progress = $service->markComplete($request->user(), $lesson);

        return response()->json([
            'message' => 'تم إكمال الدرس.',
            'is_completed' => $progress->is_completed,
        ]);
    }

    /**
     * التراجع عن الإكمال.
     */
    public function incomplete(Request $request, Lesson $lesson, ProgressService $service)
    {
        $progress = $service->markIncomplete($request->user(), $lesson);

        return response()->json([
            'message' => 'تم التراجع عن الإكمال.',
            'is_completed' => $progress->is_completed,
        ]);
    }

    /**
     * تسجيل وقت المشاهدة (ثوانٍ).
     */
    public function watchTime(Request $request, Lesson $lesson, ProgressService $service)
    {
        $validated = $request->validate([
            'seconds' => ['required', 'integer', 'min:1', 'max:7200'],
        ]);

        $service->addWatchTime($request->user(), $lesson, $validated['seconds']);

        return response()->json(['message' => 'تم تسجيل الوقت.']);
    }
}
