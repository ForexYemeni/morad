<?php

namespace App\Filament\Student\Pages;

use App\Enums\EnrollmentStatus;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Services\ProgressService;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * لوحة الطالب الرئيسية — تصميم Medvion المخصّص
 * (ترحيب + إحصائيات + الدورة الجارية + أهداف + دورات مقترحة + نشاط حديث).
 */
class Dashboard extends Page
{
    protected static string $routePath = '/';

    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?string $navigationLabel = 'الرئيسية';

    protected static ?string $title = 'لوحة الطالب';

    protected static ?int $navigationSort = -2;

    protected string $view = 'filament.student.dashboard';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isStudent(), 403);
    }

    public static function getRoutePath(\Filament\Panel $panel): string
    {
        return '/';
    }

    public function getUserFirstNameProperty(): string
    {
        $name = (string) auth()->user()->name;
        $parts = preg_split('/\s+/', trim($name)) ?: [$name];

        return $parts[0] ?: 'طالبنا';
    }

    /** @return array{certificates:int, hours:int, completed:int, enrolled:int} */
    public function getStatsProperty(): array
    {
        $user = auth()->user();
        $service = app(ProgressService::class);

        $enrollments = Enrollment::where('user_id', $user->id)
            ->whereIn('status', [EnrollmentStatus::Approved, EnrollmentStatus::Completed])
            ->with('course')
            ->get();

        $completed = $enrollments->where('status', EnrollmentStatus::Completed)->count();
        $enrolled = $enrollments->count();

        $hours = 0;
        foreach ($enrollments as $enrollment) {
            if ($enrollment->course) {
                $hours += (int) round($service->totalMinutes($user, $enrollment->course) / 60);
            }
        }

        // ساعات الدورات المسجلة (المخوّلة) إن لم تُسجَّل دقائق بعد
        if ($hours === 0) {
            $hours = (int) $enrollments->sum(fn ($e) => (int) ($e->course?->hours ?? 0));
        }

        $certificates = Certificate::where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->count();

        return [
            'certificates' => $certificates,
            'hours' => $hours,
            'completed' => $completed,
            'enrolled' => $enrolled,
        ];
    }

    /** الدورة الجارية (آخر درس شاهده أو أول دورة نشطة). */
    public function getCurrentCourseProperty(): ?array
    {
        $user = auth()->user();
        $service = app(ProgressService::class);

        $enrollments = Enrollment::where('user_id', $user->id)
            ->where('status', EnrollmentStatus::Approved)
            ->with('course.specialty')
            ->orderByDesc('started_at')
            ->orderByDesc('enrolled_at')
            ->get()
            ->filter(fn ($e) => $e->course !== null);

        if ($enrollments->isEmpty()) {
            $enrollments = Enrollment::where('user_id', $user->id)
                ->where('status', EnrollmentStatus::Completed)
                ->with('course.specialty')
                ->get()
                ->filter(fn ($e) => $e->course !== null);
        }

        $best = null;
        $bestPercent = -1;

        foreach ($enrollments as $enrollment) {
            $percent = $service->percentFor($user, $enrollment->course);
            if ($percent < 100 && $percent > $bestPercent) {
                $bestPercent = $percent;
                $best = $enrollment;
            }
        }

        if ($best === null && $enrollments->isNotEmpty()) {
            $best = $enrollments->first();
            $bestPercent = $service->percentFor($user, $best->course);
        }

        if ($best === null) {
            return null;
        }

        return [
            'enrollment' => $best,
            'course' => $best->course,
            'percent' => max(0, $bestPercent),
        ];
    }

    /** أهداف التدريب — مشتقّة من بيانات الطالب الحقيقية. */
    public function getGoalsProperty(): array
    {
        $user = auth()->user();
        $service = app(ProgressService::class);

        $active = Enrollment::where('user_id', $user->id)
            ->where('status', EnrollmentStatus::Approved)
            ->with('course')
            ->get();

        $certificates = Certificate::where('user_id', $user->id)->whereNull('revoked_at')->count();
        $completedCourses = Enrollment::where('user_id', $user->id)
            ->where('status', EnrollmentStatus::Completed)
            ->count();

        // الهدف 1: إكمال دورات نشطة (3 كحد أدنى)
        $activeTarget = max(3, $active->count());
        $activeDone = $active->filter(function ($e) use ($user, $service) {
            return $e->course && $service->percentFor($user, $e->course) >= 100;
        })->count();

        // الهدف 2: الشهادات (3 كحد أدنى)
        $certTarget = 3;
        $certDone = min($certificates, $certTarget);

        // الهدف 3: متوسط إنجاز الدورات النشطة
        $avg = $active->isEmpty()
            ? 0
            : (int) round($active->avg(fn ($e) => $e->course ? $service->percentFor($user, $e->course) : 0));

        return [
            [
                'label' => 'إكمال دوراتي هذه السنة',
                'done' => $activeDone,
                'target' => $activeTarget,
                'percent' => (int) min(100, round(($activeDone / max(1, $activeTarget)) * 100)),
                'icon' => '📘',
            ],
            [
                'label' => 'الحصول على شهادات معتمدة',
                'done' => $certDone,
                'target' => $certTarget,
                'percent' => (int) min(100, round(($certDone / $certTarget) * 100)),
                'icon' => '📜',
            ],
            [
                'label' => 'تطوير مهاراتي المهنية',
                'done' => $avg,
                'target' => 100,
                'percent' => $avg,
                'icon' => '🎯',
            ],
        ];
    }

    /** دورات مقترحة — منشورة وغير ملتحقة بها. */
    public function getRecommendedProperty(): Collection
    {
        $user = auth()->user();

        $enrolledIds = Enrollment::where('user_id', $user->id)
            ->pluck('course_id')
            ->all();

        return \App\Models\Course::query()
            ->published()
            ->with(['specialty', 'instructor'])
            ->whereNotIn('id', $enrolledIds)
            ->latest('published_at')
            ->latest('id')
            ->take(4)
            ->get();
    }

    /** النشاط الأخير. */
    public function getActivityProperty(): Collection
    {
        $user = auth()->user();

        return LessonProgress::where('user_id', $user->id)
            ->where(function ($q): void {
                $q->whereNotNull('last_viewed_at')
                    ->orWhere('is_completed', true);
            })
            ->with(['lesson.module.course'])
            ->get()
            ->filter(fn (LessonProgress $p) => $p->lesson !== null)
            ->sortByDesc(function (LessonProgress $p): string {
                return (string) ($p->completed_at ?? $p->last_viewed_at ?? '');
            })
            ->take(6)
            ->values();
    }
}
