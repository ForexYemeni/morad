<?php

namespace App\Filament\Student\Pages;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Exam;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * اختباراتي — الاختبارات المتاحة لدورات الطالب المسجل فيها.
 */
class MyExams extends Page implements HasTable
{
    use InteractsWithTable;

    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $navigationLabel = 'اختباراتي';

    protected static ?string $title = 'الاختبارات المتاحة';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.student.my-exams';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isStudent(), 403);
    }

    public function table(Table $table): Table
    {
        $userId = Auth::id();

        $enrolledCourseIds = Enrollment::where('user_id', $userId)
            ->whereIn('status', ['approved', 'completed'])
            ->pluck('course_id')
            ->toArray();

        return $table
            ->defaultSort('created_at', 'desc')
            ->query(Exam::with(['course', 'attempts' => fn ($q) => $q->where('user_id', $userId)])
                ->where('is_published', true)
                ->whereIn('course_id', $enrolledCourseIds))
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('الاختبار')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('course.title')
                    ->label('الدورة')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('duration_minutes')
                    ->label('المدة')
                    ->formatStateUsing(fn ($state) => "{$state} دقيقة")
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('pass_score')
                    ->label('درجة النجاح')
                    ->formatStateUsing(fn ($state) => "{$state}%")
                    ->badge()
                    ->color('warning'),

                Tables\Columns\IconColumn::make('is_final')
                    ->label('نهائي')
                    ->boolean()
                    ->color('warning'),

                Tables\Columns\TextColumn::make('best_result')
                    ->label('نتيجتي')
                    ->state(fn (Exam $record) => $record->attempts
                        ->where('status', 'graded')
                        ->max('percentage'))
                    ->formatStateUsing(fn ($state) => $state !== null ? "{$state}%" : '—')
                    ->badge()
                    ->color(fn ($state) => $state === null ? 'gray' : ($state >= 60 ? 'success' : 'danger')),

                Tables\Columns\TextColumn::make('attempts_used')
                    ->label('المحاولات')
                    ->state(fn (Exam $record) => $record->attempts->where('status', '!=', 'in_progress')->count() . '/' . $record->max_attempts),
            ])
            ->actions([
                Action::make('start')
                    ->label('ابدأ الاختبار')
                    ->icon('heroicon-o-play')
                    ->color('warning')
                    ->hidden(fn (Exam $record) => !$this->canStart($record))
                    ->url(fn (Exam $record) => route('student.exams.take', ['exam' => $record->id]))
                    ->color(fn (Exam $record) => $record->is_final ? 'warning' : 'primary'),

                Action::make('result')
                    ->label('عرض النتيجة')
                    ->icon('heroicon-o-eye')
                    ->color('success')
                    ->hidden(fn (Exam $record) => $this->bestAttempt($record) === null)
                    ->url(fn (Exam $record) => route('student.exams.take', ['exam' => $record->id])),
            ]);
    }

    private function canStart(Exam $exam): bool
    {
        if (!$exam->isOpenNow()) {
            return false;
        }

        $userId = Auth::id();
        $inProgress = $exam->attempts()
            ->where('user_id', $userId)
            ->where('status', 'in_progress')
            ->exists();

        if ($inProgress) {
            return true; // يستأنف المحاولة الجارية
        }

        return $exam->attemptsLeftFor(Auth::user()) > 0;
    }

    private function bestAttempt(Exam $exam): ?\App\Models\ExamAttempt
    {
        return $exam->attempts()
            ->where('user_id', Auth::id())
            ->where('status', 'graded')
            ->orderByDesc('percentage')
            ->first();
    }
}
