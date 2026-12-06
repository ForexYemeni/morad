<?php

namespace App\Filament\Pages;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * متابعة تقدم الطلاب — عرض الإنجاز لكل طالب في كل دورة.
 */
class StudentProgress extends Page implements Tables\Contracts\HasTable
{
    use Tables\Concerns\InteractsWithTable;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?string $navigationLabel = 'متابعة تقدم الطلاب';

    protected static ?string $title = 'متابعة تقدم الطلاب';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.student-progress';

    public ?int $courseId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasPermission('progress.view_all'), 403);

        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('courseId')
                    ->label('اختر الدورة')
                    ->options(Course::pluck('title', 'id'))
                    ->placeholder('كل الدورات')
                    ->live()
                    ->afterStateUpdated(fn ($state) => $this->courseId = $state ? (int) $state : null),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getProgressQuery())
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('الطالب')
                    ->searchable()
                    ->weight('semibold'),

                Tables\Columns\TextColumn::make('course.title')
                    ->label('الدورة')
                    ->badge()
                    ->color('gray')
                    ->limit(25),

                Tables\Columns\TextColumn::make('status')
                    ->label('حالة التسجيل')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => $state->color()),

                Tables\Columns\TextColumn::make('progress_percent')
                    ->label('نسبة الإنجاز')
                    ->state(fn (Enrollment $record): int => $this->calculatePercent($record))
                    ->badge()
                    ->color(fn (Enrollment $record): string => match (true) {
                        $this->calculatePercent($record) >= 100 => 'success',
                        $this->calculatePercent($record) >= 50 => 'info',
                        $this->calculatePercent($record) > 0 => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('completed_count')
                    ->label('دروس مكتملة')
                    ->state(fn (Enrollment $record): string => $this->completedOf($record).' / '.$this->totalOf($record)),

                Tables\Columns\TextColumn::make('last_lesson')
                    ->label('آخر درس تمت مشاهدته')
                    ->state(fn (Enrollment $record): string => $this->lastViewed($record))
                    ->limit(30)
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('last_activity')
                    ->label('آخر نشاط')
                    ->state(fn (Enrollment $record): ?string => $this->lastActivity($record)?->format('Y/m/d H:i'))
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('total_minutes')
                    ->label('إجمالي دقائق التعلم')
                    ->state(fn (Enrollment $record): int => $this->totalWatchedMinutes($record))
                    ->suffix(' د')
                    ->badge()
                    ->color('info'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('حالة التسجيل')
                    ->options(
                        collect(EnrollmentStatus::cases())
                            ->mapWithKeys(fn (EnrollmentStatus $s) => [$s->value => $s->label()])
                            ->toArray()
                    ),
            ])
            ->defaultSort('enrolled_at', 'desc');
    }

    private function getProgressQuery()
    {
        $query = Enrollment::query()
            ->with(['user', 'course'])
            ->whereIn('status', [EnrollmentStatus::Approved, EnrollmentStatus::Completed]);

        if ($this->courseId) {
            $query->where('course_id', $this->courseId);
        }

        return $query;
    }

    private function totalLessons(Enrollment $enrollment): int
    {
        return $enrollment->course
            ? $enrollment->course->modules()->withCount('lessons')->get()->sum('lessons_count')
            : 0;
    }

    private function totalOf(Enrollment $enrollment): int
    {
        return $this->totalLessons($enrollment);
    }

    private function completedOf(Enrollment $enrollment): int
    {
        $lessonIds = $enrollment->course
            ? \App\Models\Lesson::whereIn(
                    'module_id',
                    $enrollment->course->modules()->select('id')
                )->pluck('id')
            : collect();

        if ($lessonIds->isEmpty()) {
            return 0;
        }

        return \App\Models\LessonProgress::where('user_id', $enrollment->user_id)
            ->whereIn('lesson_id', $lessonIds)
            ->where('is_completed', true)
            ->count();
    }

    private function calculatePercent(Enrollment $enrollment): int
    {
        $total = $this->totalLessons($enrollment);

        if ($total === 0) {
            return 0;
        }

        return (int) round(($this->completedOf($enrollment) / $total) * 100);
    }

    private function lastViewed(Enrollment $enrollment): ?string
    {
        $lessonIds = $enrollment->course
            ? \App\Models\Lesson::whereIn(
                    'module_id',
                    $enrollment->course->modules()->select('id')
                )->pluck('id')
            : collect();

        if ($lessonIds->isEmpty()) {
            return null;
        }

        $progress = \App\Models\LessonProgress::where('user_id', $enrollment->user_id)
            ->whereIn('lesson_id', $lessonIds)
            ->orderByDesc('last_viewed_at')
            ->with('lesson')
            ->first();

        return $progress?->lesson?->title;
    }

    private function lastActivity(Enrollment $enrollment): ?\Illuminate\Support\Carbon
    {
        $lessonIds = $enrollment->course
            ? \App\Models\Lesson::whereIn(
                    'module_id',
                    $enrollment->course->modules()->select('id')
                )->pluck('id')
            : collect();

        if ($lessonIds->isEmpty()) {
            return null;
        }

        return \App\Models\LessonProgress::where('user_id', $enrollment->user_id)
            ->whereIn('lesson_id', $lessonIds)
            ->max('last_viewed_at');
    }

    private function totalWatchedMinutes(Enrollment $enrollment): int
    {
        $lessonIds = $enrollment->course
            ? \App\Models\Lesson::whereIn(
                    'module_id',
                    $enrollment->course->modules()->select('id')
                )->pluck('id')
            : collect();

        if ($lessonIds->isEmpty()) {
            return 0;
        }

        $seconds = \App\Models\LessonProgress::where('user_id', $enrollment->user_id)
            ->whereIn('lesson_id', $lessonIds)
            ->sum('watched_seconds');

        return (int) round($seconds / 60);
    }
}
