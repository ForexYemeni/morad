<?php

namespace App\Filament\Instructor\Widgets;

use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class InstructorStats extends BaseWidget
{
    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        $user = auth()->user();

        $myCourseIds = Course::where('instructor_id', $user->id)
            ->pluck('id')
            ->merge($user->assignedCourses()->pluck('courses.id'))
            ->unique();

        $total = Course::whereIn('id', $myCourseIds)->count();
        $published = Course::whereIn('id', $myCourseIds)
            ->where('status', CourseStatus::Published)
            ->count();

        $students = Enrollment::whereIn('course_id', $myCourseIds)
            ->whereIn('status', [EnrollmentStatus::Approved, EnrollmentStatus::Completed])
            ->distinct()
            ->count('user_id');

        $enrollments = Enrollment::whereIn('course_id', $myCourseIds)->count();

        $pending = Enrollment::whereIn('course_id', $myCourseIds)
            ->where('status', EnrollmentStatus::Pending)
            ->count();

        return [
            Stat::make('دوراتي', $total)
                ->description('إجمالي الدورات المسندة')
                ->descriptionIcon('heroicon-m-book-open')
                ->color('teal'),

            Stat::make('الدورات المنشورة', $published)
                ->description('متاحة للطلاب')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),

            Stat::make('طلابي', $students)
                ->description('ملتحقون بدوراتي')
                ->descriptionIcon('heroicon-m-users')
                ->color('indigo'),

            Stat::make('إجمالي التسجيلات', $enrollments)
                ->description('كل التسجيلات')
                ->descriptionIcon('heroicon-m-clipboard-document-list')
                ->color('info'),

            Stat::make('طلبات معلقة', $pending)
                ->description('بانتظار المراجعة')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),
        ];
    }
}
