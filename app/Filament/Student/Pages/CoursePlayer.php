<?php

namespace App\Filament\Student\Pages;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Services\ProgressService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * مشاهدة دروس الدورة — وحدات ودروس بتصميم Medvion فاخر.
 * الطالب يعرف مكان وصوله وحالة كل درس بسهولة.
 */
class CoursePlayer extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static ?string $navigationLabel = 'مشغّل الدورات';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.student.course-player';

    public Course $course;

    public ?Lesson $currentLesson = null;

    public bool $isEnrolled = false;

    /** @var array<int, true> معرّفات الدروس المكتملة للطالب الحالي */
    public array $completedIds = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->isStudent(), 403);

        $courseId = (int) request()->query('courseId', 0);
        abort_if($courseId <= 0, 404, 'الدورة غير موجودة.');

        $this->course = Course::with(['modules.lessons.attachments', 'specialty', 'instructor', 'level'])
            ->findOrFail($courseId);

        // التحقق من وجود تسجيل مقبول
        $this->isEnrolled = Enrollment::where('user_id', auth()->id())
            ->where('course_id', $this->course->id)
            ->whereIn('status', [EnrollmentStatus::Approved, EnrollmentStatus::Completed])
            ->exists();

        abort_unless($this->isEnrolled || $this->course->modules()
            ->with('lessons')
            ->get()
            ->pluck('lessons')
            ->flatten()
            ->contains('is_free', true), 403,
            'يجب أن تكون مسجولاً في هذه الدورة.');

        $this->refreshProgressState();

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

        abort_unless($lesson->is_free || $this->isEnrolled || $user->isAdmin(), 403);

        $this->currentLesson = $lesson;

        // تسجيل المشاهدة
        app(ProgressService::class)->recordView($user, $lesson);

        $this->refreshProgressState();
    }

    public function markComplete(): void
    {
        if ($this->currentLesson === null) {
            return;
        }

        app(ProgressService::class)->markComplete(auth()->user(), $this->currentLesson);

        $this->refreshProgressState();

        Notification::make()
            ->title('تم إكمال الدرس')
            ->body('أحسنت! تم حساب تقدمك تلقائياً.')
            ->success()
            ->send();
    }

    public function getPercentProperty(): int
    {
        return app(ProgressService::class)->percentFor(auth()->user(), $this->course);
    }

    public function getCompletedCountProperty(): int
    {
        return count($this->completedIds);
    }

    public function getTotalLessonsProperty(): int
    {
        return app(ProgressService::class)->totalLessons($this->course);
    }

    /** هل يمكن للطالب فتح هذا الدرس؟ */
    public function canOpenLesson(Lesson $lesson): bool
    {
        return $lesson->is_free
            || $this->isEnrolled
            || auth()->user()?->isAdmin() === true;
    }

    public function isCompleted(Lesson $lesson): bool
    {
        return isset($this->completedIds[$lesson->id]);
    }

    /** الدرس السابق في ترتيب الدورة (أو null) */
    public function getPreviousLessonProperty(): ?Lesson
    {
        $flat = $this->flatLessons();
        $idx = $this->currentLesson
            ? $flat->search(fn (Lesson $l): bool => $l->id === $this->currentLesson->id)
            : false;

        if ($idx === false || $idx === 0) {
            return null;
        }

        return $flat[$idx - 1];
    }

    /** الدرس التالي في ترتيب الدورة (أو null) */
    public function getNextLessonProperty(): ?Lesson
    {
        $flat = $this->flatLessons();
        $idx = $this->currentLesson
            ? $flat->search(fn (Lesson $l): bool => $l->id === $this->currentLesson->id)
            : false;

        if ($idx === false || $idx >= $flat->count() - 1) {
            return null;
        }

        return $flat[$idx + 1];
    }

    /** @return Collection<int, Lesson> */
    private function flatLessons(): Collection
    {
        return $this->course->modules
            ->flatMap(fn ($module): Collection => $module->lessons)
            ->values();
    }

    private function refreshProgressState(): void
    {
        $user = auth()->user();

        $this->completedIds = LessonProgress::where('user_id', $user->id)
            ->whereIn('lesson_id', function ($query): void {
                $query->select('id')
                    ->from('lessons')
                    ->whereIn('module_id', $this->course->modules()->select('id'));
            })
            ->where('is_completed', true)
            ->pluck('lesson_id')
            ->flip()
            ->map(fn ($v): bool => true)
            ->all();
    }

    private function firstAvailableLesson(): ?Lesson
    {
        return Lesson::whereIn('module_id', $this->course->modules()->select('id'))
            ->orderBy('id')
            ->first();
    }
}
