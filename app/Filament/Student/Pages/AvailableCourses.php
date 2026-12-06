<?php

namespace App\Filament\Student\Pages;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Specialty;
use App\Services\EnrollmentService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * الدورات المتاحة — بطاقات فاخرة مع فلاتر تخصص وطلب الالتحاق.
 */
class AvailableCourses extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $navigationLabel = 'الدورات المتاحة';

    protected static ?string $title = 'الدورات المتاحة';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.student.available-courses';

    public ?int $specialtyFilter = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isStudent(), 403);
    }

    /**
     * @return Collection<int, Specialty>
     */
    public function getSpecialtiesProperty(): Collection
    {
        return Specialty::where('status', 'active')->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Course>
     */
    public function getCoursesProperty(): Collection
    {
        $user = auth()->user();

        return $this->getCoursesQuery()
            ->with(['specialty', 'level', 'instructor'])
            ->get()
            ->each(function (Course $course) use ($user): void {
                $course->setAttribute(
                    'my_enrollment',
                    Enrollment::where('user_id', $user->id)
                        ->where('course_id', $course->id)
                        ->first()
                );
            });
    }

    public function setSpecialtyFilter(?int $specialtyId): void
    {
        $this->specialtyFilter = $specialtyId;
    }

    public function requestEnrollment(int $courseId): void
    {
        $user = auth()->user();
        $course = Course::findOrFail($courseId);

        abort_unless($user?->isStudent(), 403);

        if (! $course->enrollment_open) {
            Notification::make()
                ->title('الالتحاق مغلق حالياً')
                ->warning()
                ->send();

            return;
        }

        // الدورات المدفوعة → صفحة الدفع
        if ($course->requiresPayment()) {
            redirect()->to('/student/pay-course?courseId=' . $course->id);

            return;
        }

        try {
            app(EnrollmentService::class)->request($user, $course);

            Notification::make()
                ->title('تم إرسال الطلب')
                ->body('طلب الالتحاق ب " '.$course->title.' " قيد المراجعة.')
                ->success()
                ->send();
        } catch (ValidationException $e) {
            Notification::make()
                ->title('تعذّر إرسال الطلب')
                ->body(implode(' ', $e->errors()))
                ->danger()
                ->send();
        }
    }

    private function getCoursesQuery(): Builder
    {
        $query = Course::query()
            ->published()
            ->where('enrollment_open', true);

        if ($this->specialtyFilter) {
            $query->where('specialty_id', $this->specialtyFilter);
        }

        return $query->orderBy('title');
    }
}
