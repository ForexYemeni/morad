<?php

namespace App\Filament\Student\Pages;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Services\ProgressService;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

/**
 * تقدمي — نسبة الإنجاز في كل دورة (محسوبة تلقائياً).
 */
class MyProgress extends Page implements HasTable
{
    use InteractsWithTable;

    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?string $navigationLabel = 'تقدمي';

    protected static ?string $title = 'تقدمي في الدورات';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.student.my-progress';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isStudent(), 403);
    }

    public function table(Table $table): Table
    {
        $service = app(ProgressService::class);
        $user = auth()->user();

        return $table
            ->query(
                Enrollment::query()
                    ->where('user_id', $user->id)
                    ->whereIn('status', [EnrollmentStatus::Approved, EnrollmentStatus::Completed])
                    ->with(['course.specialty'])
            )
            ->columns([
                Tables\Columns\TextColumn::make('course.title')
                    ->label('الدورة')
                    ->weight('semibold')
                    ->limit(35),

                Tables\Columns\TextColumn::make('course.specialty.name')
                    ->label('التخصص')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('progress_percent')
                    ->label('نسبة الإنجاز')
                    ->state(fn (Enrollment $record): int => $service->percentFor($user, $record->course))
                    ->badge()
                    ->color(fn (Enrollment $record): string => match (true) {
                        $service->percentFor($user, $record->course) >= 100 => 'success',
                        $service->percentFor($user, $record->course) >= 50 => 'info',
                        $service->percentFor($user, $record->course) > 0 => 'warning',
                        default => 'gray',
                    })
                    ->suffix('%'),

                Tables\Columns\TextColumn::make('progress_bar')
                    ->label('التقدم')
                    ->state(function (Enrollment $record) use ($service, $user): string {
                        $percent = $service->percentFor($user, $record->course);
                        $filled = (int) round($percent / 10);
                        $bar = str_repeat('█', $filled).str_repeat('░', 10 - $filled);

                        return $bar.' '.$percent.'%';
                    })
                    ->badge()
                    ->color(fn (Enrollment $record): string => match (true) {
                        $service->percentFor($user, $record->course) >= 100 => 'success',
                        $service->percentFor($user, $record->course) >= 50 => 'info',
                        $service->percentFor($user, $record->course) > 0 => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('completed')
                    ->label('الدروس المكتملة')
                    ->state(function (Enrollment $record) use ($service, $user): string {
                        return $service->completedCount($user, $record->course)
                            .' / '.$service->totalLessons($record->course);
                    }),

                Tables\Columns\TextColumn::make('last_lesson')
                    ->label('آخر درس تمت مشاهدته')
                    ->state(fn (Enrollment $record): string => $service->lastViewedLesson($user, $record->course)?->title ?? '—')
                    ->limit(30),

                Tables\Columns\TextColumn::make('total_minutes')
                    ->label('إجمالي دقائق التعلم')
                    ->state(fn (Enrollment $record): int => $service->totalMinutes($user, $record->course))
                    ->suffix(' د')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => $state->color()),
            ])
            ->defaultSort('enrolled_at', 'desc');
    }
}
