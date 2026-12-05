<?php

namespace App\Filament\Student\Pages;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Services\ProgressService;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * دوراتي — بطاقات فاخرة لنِسب الإنجاز ومتابعة الدروس.
 */
class MyCourses extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'دوراتي';

    protected static ?string $title = 'دوراتي';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.student.my-courses';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isStudent(), 403);
    }

    /**
     * @return Collection<int, array{enrollment: Enrollment, percent: int}>
     */
    public function getEnrollmentsProperty(): Collection
    {
        $service = app(ProgressService::class);
        $user = auth()->user();

        return Enrollment::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [EnrollmentStatus::Approved, EnrollmentStatus::Completed])
            ->with(['course.specialty', 'course.instructor'])
            ->orderByDesc('enrolled_at')
            ->get()
            ->map(fn (Enrollment $enrollment): array => [
                'enrollment' => $enrollment,
                'percent' => $service->percentFor($user, $enrollment->course),
            ]);
    }
}
