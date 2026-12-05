<?php

namespace App\Filament\Instructor\Pages;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * طلابي — الطلاب المسجلون في دورات المدرب فقط.
 */
class MyStudents extends Page implements HasTable
{
    use InteractsWithTable;

    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $navigationLabel = 'طلابي';

    protected static ?string $title = 'طلابي';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.instructor.my-students';

    public ?int $courseFilter = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isInstructor(), 403);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getQuery())
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('الطالب')
                    ->weight('semibold')
                    ->searchable(),

                Tables\Columns\TextColumn::make('user.email')
                    ->label('البريد')
                    ->copyable()
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('course.title')
                    ->label('الدورة')
                    ->badge()
                    ->color('gray')
                    ->limit(25),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => $state->color()),

                Tables\Columns\TextColumn::make('enrolled_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime('Y/m/d')
                    ->sortable(),

                Tables\Columns\TextColumn::make('progress')
                    ->label('نسبة الإنجاز')
                    ->state(function (Enrollment $record): string {
                        if (! $record->course) {
                            return '0%';
                        }

                        $percent = app(\App\Services\ProgressService::class)
                            ->percentFor($record->user, $record->course);

                        return $percent.'%';
                    })
                    ->badge()
                    ->color(function (Enrollment $record): string {
                        if (! $record->course) {
                            return 'gray';
                        }

                        $percent = app(\App\Services\ProgressService::class)
                            ->percentFor($record->user, $record->course);

                        return match (true) {
                            $percent >= 100 => 'success',
                            $percent >= 50 => 'info',
                            $percent > 0 => 'warning',
                            default => 'gray',
                        };
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('course_id')
                    ->label('الدورة')
                    ->options(fn () => $this->getMyCourseOptions())
                    ->placeholder('كل دوراتي')
                    ->query(function ($query, array $state) {
                        if (! empty($state['value'])) {
                            $query->where('course_id', $state['value']);
                        }

                        return $query;
                    }),
            ])
            ->defaultSort('enrolled_at', 'desc');
    }

    private function getQuery(): Builder
    {
        $user = auth()->user();

        $query = Enrollment::query()
            ->whereIn('course_id', $this->getMyCourseIds())
            ->with(['user', 'course']);

        if ($this->courseFilter) {
            $query->where('course_id', $this->courseFilter);
        }

        return $query;
    }

    private function getMyCourseIds(): \Illuminate\Support\Collection
    {
        $user = auth()->user();

        return Course::where('instructor_id', $user->id)
            ->pluck('id')
            ->merge($user->assignedCourses()->pluck('courses.id'))
            ->unique();
    }

    private function getMyCourseOptions(): array
    {
        return Course::whereIn('id', $this->getMyCourseIds())
            ->pluck('title', 'id')
            ->toArray();
    }
}
