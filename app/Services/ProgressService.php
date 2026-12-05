<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * خدمة متابعة الإنجاز — الحساب تلقائي بالكامل،
 * ولا يمكن لأي طالب تعديل نسبته يدوياً.
 */
class ProgressService
{
    /**
     * تسجيل مشاهدة درس (آخر نشاط) — لا يعني إكماله.
     */
    public function recordView(User $student, Lesson $lesson): LessonProgress
    {
        $this->assertCanAccess($student, $lesson);

        $progress = LessonProgress::firstOrCreate(
            ['user_id' => $student->id, 'lesson_id' => $lesson->id],
            ['last_viewed_at' => now()]
        );

        $progress->update(['last_viewed_at' => now()]);

        return $progress;
    }

    /**
     * تسجيل إكمال درس — يحسب نسبة الإنجاز تلقائياً.
     */
    public function markComplete(User $student, Lesson $lesson): LessonProgress
    {
        $this->assertCanAccess($student, $lesson);

        $progress = LessonProgress::firstOrCreate(
            ['user_id' => $student->id, 'lesson_id' => $lesson->id]
        );

        if (! $progress->is_completed) {
            $progress->update([
                'is_completed' => true,
                'completed_at' => now(),
                'last_viewed_at' => now(),
            ]);
        }

        // تحديث حالة التسجيل عند اكتمال كل الدروس
        $this->syncEnrollmentCompletion($student, $lesson->module->course);

        return $progress;
    }

    /**
     * التراجع عن إكمال درس (للطالب — تصحيح خطأ).
     */
    public function markIncomplete(User $student, Lesson $lesson): LessonProgress
    {
        $progress = LessonProgress::where('user_id', $student->id)
            ->where('lesson_id', $lesson->id)
            ->first();

        abort_unless($progress !== null, 404);

        $progress->update([
            'is_completed' => false,
            'completed_at' => null,
        ]);

        return $progress;
    }

    /**
     * تسجيل وقت مشاهدة (ثوانٍ) — يُضاف لإجمالي مدة التعلم.
     */
    public function addWatchTime(User $student, Lesson $lesson, int $seconds): LessonProgress
    {
        $this->assertCanAccess($student, $lesson);

        abort_if($seconds < 0 || $seconds > 7200, 422, 'وقت المشاهدة غير صالح.');

        $progress = LessonProgress::firstOrCreate(
            ['user_id' => $student->id, 'lesson_id' => $lesson->id]
        );

        $progress->increment('watched_seconds', $seconds);
        $progress->update(['last_viewed_at' => now()]);

        return $progress->fresh();
    }

    /**
     * حساب نسبة إنجاز الطالب في دورة — تلقائي دائماً.
     */
    public function percentFor(User $student, Course $course): int
    {
        $total = $this->totalLessons($course);

        if ($total === 0) {
            return 0;
        }

        return (int) round(($this->completedCount($student, $course) / $total) * 100);
    }

    public function completedCount(User $student, Course $course): int
    {
        $lessonIds = $this->lessonIds($course);

        if ($lessonIds->isEmpty()) {
            return 0;
        }

        return LessonProgress::where('user_id', $student->id)
            ->whereIn('lesson_id', $lessonIds)
            ->where('is_completed', true)
            ->count();
    }

    public function totalLessons(Course $course): int
    {
        return Lesson::whereIn('module_id', $course->modules()->select('id'))->count();
    }

    /**
     * آخر درس تمت مشاهدته في الدورة.
     */
    public function lastViewedLesson(User $student, Course $course): ?Lesson
    {
        $lessonIds = $this->lessonIds($course);

        if ($lessonIds->isEmpty()) {
            return null;
        }

        return Lesson::whereIn('id', $lessonIds)
            ->whereIn('id', function ($query) use ($student) {
                $query->select('lesson_id')
                    ->from('lesson_progress')
                    ->where('user_id', $student->id)
                    ->whereNotNull('last_viewed_at')
                    ->orderByDesc('last_viewed_at');
            })
            ->first();
    }

    /**
     * إجمالي دقائق التعلم في دورة.
     */
    public function totalMinutes(User $student, Course $course): int
    {
        $lessonIds = $this->lessonIds($course);

        if ($lessonIds->isEmpty()) {
            return 0;
        }

        $seconds = LessonProgress::where('user_id', $student->id)
            ->whereIn('lesson_id', $lessonIds)
            ->sum('watched_seconds');

        return (int) round($seconds / 60);
    }

    private function lessonIds(Course $course): \Illuminate\Support\Collection
    {
        return Lesson::whereIn('module_id', $course->modules()->select('id'))->pluck('id');
    }

    private function assertCanAccess(User $student, Lesson $lesson): void
    {
        $course = $lesson->module?->course;
        abort_unless($course !== null, 404);

        // الدروس المجانية متاحة للجميع المسجلين
        if ($lesson->is_free) {
            abort_unless($student->isAdmin() || $student->isInstructor() || $student->isStudent(), 403);

            return;
        }

        // غير المتاح: يجب أن يكون لديه تسجيل مقبول
        $hasEnrollment = Enrollment::where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->whereIn('status', ['approved', 'completed'])
            ->exists();

        $isStaff = $student->isAdmin() || $course->instructor_id === $student->id;

        abort_unless($hasEnrollment || $isStaff, 403,
            'يجب أن تكون مسجلاً في هذه الدورة أولاً.');
    }

    private function syncEnrollmentCompletion(User $student, ?Course $course): void
    {
        if ($course === null) {
            return;
        }

        $percent = $this->percentFor($student, $course);

        if ($percent >= 100) {
            Enrollment::where('user_id', $student->id)
                ->where('course_id', $course->id)
                ->where('status', 'approved')
                ->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);
        }
    }
}
