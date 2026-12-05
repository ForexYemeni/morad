<?php

namespace App\Filament\Student\Widgets;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Services\ProgressService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StudentStats extends BaseWidget
{
    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        $user = auth()->user();
        $service = app(ProgressService::class);

        $active = Enrollment::where('user_id', $user->id)
            ->where('status', EnrollmentStatus::Approved)
            ->count();

        $completed = Enrollment::where('user_id', $user->id)
            ->where('status', EnrollmentStatus::Completed)
            ->count();

        $pending = Enrollment::where('user_id', $user->id)
            ->where('status', EnrollmentStatus::Pending)
            ->count();

        // متوسط الإنجاز في الدورات النشطة
        $courses = Enrollment::where('user_id', $user->id)
            ->where('status', EnrollmentStatus::Approved)
            ->with('course')
            ->get()
            ->pluck('course')
            ->filter();

        $avg = $courses->isEmpty()
            ? 0
            : (int) round($courses->avg(fn ($c) => $service->percentFor($user, $c)));

        $minutes = $courses->sum(fn ($c) => $service->totalMinutes($user, $c));

        return [
            Stat::make('دوراتي النشطة', $active)
                ->description('قيد الدراسة')
                ->descriptionIcon('heroicon-m-book-open')
                ->color('indigo'),

            Stat::make('الدورات المكتملة', $completed)
                ->description('شهادات محتملة')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success'),

            Stat::make('طلبات معلقة', $pending)
                ->description('قيد المراجعة')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make('متوسط الإنجاز', $avg.'%')
                ->description('في دوراتي النشطة')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('info'),

            Stat::make('دقائق التعلم', $minutes)
                ->description('إجمالي وقت الدراسة')
                ->descriptionIcon('heroicon-m-clock')
                ->color('gray'),
        ];
    }
}
