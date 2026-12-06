<?php

namespace App\Filament\Instructor\Pages;

use App\Enums\CourseStatus;
use App\Models\Course;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * دوراتي — الدورات المسندة للمدرب فقط.
 */
class MyCourses extends Page implements HasTable
{
    use InteractsWithTable;

    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'دوراتي';

    protected static ?string $title = 'دوراتي';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.instructor.my-courses';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isInstructor(), 403);
    }

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('createCourse')
                ->label('إنشاء دورة')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->url('/instructor/create-course')
                ->button(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getMyCoursesQuery())
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('الدورة')
                    ->weight('semibold')
                    ->searchable()
                    ->limit(35),

                Tables\Columns\TextColumn::make('specialty.name')
                    ->label('التخصص')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('level.name')
                    ->label('المستوى')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => $state->color()),

                Tables\Columns\TextColumn::make('enrollments_count')
                    ->label('الملتحقون')
                    ->counts('enrollments')
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('modules_count')
                    ->label('الوحدات')
                    ->state(fn (Course $record): int => $record->modules()->count())
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('hours')
                    ->label('الساعات')
                    ->suffix(' س')
                    ->badge()
                    ->color('gray'),
            ])
            ->actions([
                Action::make('manageContent')
                    ->label('إدارة المحتوى')
                    ->icon('heroicon-o-pencil-square')
                    ->color('primary')
                    ->url(fn (Course $record): string => '/instructor/course-content?courseId='.$record->id),
            ])
            ->defaultSort('created_at', 'desc');
    }

    private function getMyCoursesQuery(): Builder
    {
        $user = auth()->user();

        return Course::query()
            ->where(function (Builder $query) use ($user) {
                $query->where('instructor_id', $user->id)
                    ->orWhereHas('additionalInstructors', fn ($q) => $q->where('users.id', $user->id));
            })
            ->with(['specialty', 'level']);
    }
}
