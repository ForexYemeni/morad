<?php

namespace App\Filament\Student\Pages;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\ProgressService;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

/**
 * دوراتي — الدورات المقبولة مع نسبة الإنجاز وزر متابعة.
 */
class MyCourses extends Page implements HasTable
{
    use InteractsWithTable;

    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'دوراتي';

    protected static ?string $title = 'دوراتي';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.student.my-courses';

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
                    ->with(['course.specialty', 'course.instructor'])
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

                Tables\Columns\TextColumn::make('course.instructor.name')
                    ->label('المدرب')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('percent')
                    ->label('الإنجاز')
                    ->state(fn (Enrollment $record): string => $service->percentFor($user, $record->course).'%')
                    ->badge()
                    ->color(fn (Enrollment $record): string => match (true) {
                        $service->percentFor($user, $record->course) >= 100 => 'success',
                        $service->percentFor($user, $record->course) >= 50 => 'info',
                        $service->percentFor($user, $record->course) > 0 => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => $state->color()),

                Tables\Columns\TextColumn::make('started_at')
                    ->label('بدأ الالتحاق')
                    ->dateTime('Y/m/d')
                    ->placeholder('—'),
            ])
            ->actions([
                Action::make('continue')
                    ->label('متابعة الدروس')
                    ->icon('heroicon-o-play')
                    ->color('primary')
                    ->url(fn (Enrollment $record): string => '/student/course-player?courseId='.$record->course_id),
            ])
            ->defaultSort('enrolled_at', 'desc');
    }
}
