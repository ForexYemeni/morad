<?php

namespace App\Filament\Student\Pages;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Services\ProgressService;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * مشاهدة دروس الدورة — الوحدات والدروس مع إمكانية الإكمال.
 * الطالب يعرف مكان وصوله بسهولة.
 */
class CoursePlayer extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static ?string $navigationLabel = 'مشغّل الدورات';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.student.course-player';

    public Course $course;

    public ?Lesson $currentLesson = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isStudent(), 403);

        $courseId = (int) request()->query('courseId', 0);
        abort_if($courseId <= 0, 404, 'الدورة غير موجودة.');

        $this->course = Course::with(['modules.lessons.attachments', 'specialty'])
            ->findOrFail($courseId);

        // التحقق من وجود تسجيل مقبول
        $enrollment = Enrollment::where('user_id', auth()->id())
            ->where('course_id', $this->course->id)
            ->whereIn('status', [EnrollmentStatus::Approved, EnrollmentStatus::Completed])
            ->first();

        abort_unless($enrollment !== null || $this->course->modules()
            ->with('lessons')
            ->get()
            ->pluck('lessons')
            ->flatten()
            ->contains('is_free', true), 403,
            'يجب أن تكون مسجولاً في هذه الدورة.');

        // أول درس متاح كنقطة بداية (أو آخر درس تمت مشاهدته)
        $service = app(ProgressService::class);
        $this->currentLesson = $service->lastViewedLesson(auth()->user(), $this->course)
            ?? $this->firstAvailableLesson();
    }

    public function selectLesson(int $lessonId): void
    {
        $lesson = Lesson::findOrFail($lessonId);

        // يجب أن يكون الدرس ضمن دورة الطالب
        abort_unless($lesson->module->course_id === $this->course->id, 404);

        $user = auth()->user();
        $isEnrolled = Enrollment::where('user_id', $user->id)
            ->where('course_id', $this->course->id)
            ->whereIn('status', [EnrollmentStatus::Approved, EnrollmentStatus::Completed])
            ->exists();

        abort_unless($lesson->is_free || $isEnrolled || $user->isAdmin(), 403);

        $this->currentLesson = $lesson;

        // تسجيل المشاهدة
        app(ProgressService::class)->recordView($user, $lesson);
    }

    public function markComplete(): void
    {
        if ($this->currentLesson === null) {
            return;
        }

        app(ProgressService::class)->markComplete(auth()->user(), $this->currentLesson);

        \Filament\Notifications\Notification::make()
            ->title('تم إكمال الدرس')
            ->success()
            ->send();
    }

    public function getPercentProperty(): int
    {
        return app(ProgressService::class)
            ->percentFor(auth()->user(), $this->course);
    }

    private function firstAvailableLesson(): ?Lesson
    {
        return Lesson::whereIn('module_id', $this->course->modules()->select('id'))
            ->orderBy('id')
            ->first();
    }
}
