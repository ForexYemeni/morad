<?php

namespace App\Filament\Widgets;

use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Specialty;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        $students = User::whereHas('role', fn ($q) => $q->where('slug', 'student'))->count();
        $instructors = User::whereHas('role', fn ($q) => $q->where('slug', 'instructor'))->count();
        $courses = Course::count();
        $published = Course::where('status', CourseStatus::Published)->count();
        $drafts = Course::where('status', CourseStatus::Draft)->count();
        $enrollments = Enrollment::count();

        return [
            Stat::make('إجمالي المتدربين', $students)
                ->description('طالب مسجل')
                ->descriptionIcon('heroicon-m-users')
                ->color('indigo'),

            Stat::make('إجمالي المدربين', $instructors)
                ->description('مدرب نشط')
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('teal'),

            Stat::make('إجمالي الدورات', $courses)
                ->description('كل الدورات')
                ->descriptionIcon('heroicon-m-book-open')
                ->color('primary'),

            Stat::make('الدورات المنشورة', $published)
                ->description('متاحة للالتحاق')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),

            Stat::make('الدورات المسودة', $drafts)
                ->description('غير منشورة بعد')
                ->descriptionIcon('heroicon-m-pencil-square')
                ->color('warning'),

            Stat::make('إجمالي التسجيلات', $enrollments)
                ->description('طلب وملتحق')
                ->descriptionIcon('heroicon-m-clipboard-document-list')
                ->color('info'),

            Stat::make('التخصصات', Specialty::count())
                ->description('تخصص تعليمي')
                ->descriptionIcon('heroicon-m-squares-2x2')
                ->color('gray'),
        ];
    }
}
