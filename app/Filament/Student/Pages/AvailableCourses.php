<?php

namespace App\Filament\Student\Pages;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\EnrollmentService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * الدورات المتاحة للالتحاق — الطالب يتصفح ويطلب الالتحاق.
 */
class AvailableCourses extends Page implements HasTable
{
    use InteractsWithTable;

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

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('specialtyFilter')
                    ->label('تصفية حسب التخصص')
                    ->options(\App\Models\Specialty::where('status', 'active')->pluck('name', 'id'))
                    ->placeholder('كل التخصصات')
                    ->live()
                    ->afterStateUpdated(fn ($state) => $this->specialtyFilter = $state ? (int) $state : null),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getCoursesQuery())
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('الدورة')
                    ->searchable()
                    ->weight('semibold')
                    ->limit(35),

                Tables\Columns\TextColumn::make('specialty.name')
                    ->label('التخصص')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('level.name')
                    ->label('المستوى')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('instructor.name')
                    ->label('المدرب')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('hours')
                    ->label('الساعات')
                    ->badge()
                    ->color('gray')
                    ->suffix(' س'),

                Tables\Columns\TextColumn::make('type')
                    ->label('النوع')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => $state->value === 'free' ? 'success' : 'warning'),

                Tables\Columns\TextColumn::make('my_status')
                    ->label('حالة طلبي')
                    ->state(function (Course $record): ?string {
                        $enrollment = Enrollment::where('user_id', auth()->id())
                            ->where('course_id', $record->id)
                            ->first();

                        return $enrollment?->status->label();
                    })
                    ->badge()
                    ->color(function (Course $record): string {
                        $enrollment = Enrollment::where('user_id', auth()->id())
                            ->where('course_id', $record->id)
                            ->first();

                        return $enrollment?->status->color() ?? 'gray';
                    })
                    ->placeholder('غير مسجل'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('specialty_id')
                    ->label('التخصص')
                    ->relationship('specialty', 'name')
                    ->preload(),
            ])
            ->actions([
                Action::make('requestEnrollment')
                    ->label('طلب الالتحاق')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('طلب التحاق')
                    ->modalDescription('سيُرسل طلبك إلى الإدارة للمراجعة.')
                    ->visible(function (Course $record): bool {
                        $user = auth()->user();
                        if (! $user || ! $user->isStudent()) {
                            return false;
                        }

                        if (! $record->enrollment_open) {
                            return false;
                        }

                        return ! Enrollment::where('user_id', $user->id)
                            ->where('course_id', $record->id)
                            ->exists();
                    })
                    ->action(function (Course $record): void {
                        try {
                            app(EnrollmentService::class)
                                ->request(auth()->user(), $record);

                            \Filament\Notifications\Notification::make()
                                ->title('تم إرسال الطلب')
                                ->body('طلب الالتحاق ب "'.$record->title.'" قيد المراجعة.')
                                ->success()
                                ->send();
                        } catch (\Illuminate\Validation\ValidationException $e) {
                            \Filament\Notifications\Notification::make()
                                ->title('تعذّر إرسال الطلب')
                                ->body(implode(' ', $e->errors()))
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->defaultSort('title')
            ->paginated(10);
    }

    private function getCoursesQuery(): Builder
    {
        $query = Course::query()
            ->published()
            ->with(['specialty', 'level', 'instructor'])
            ->where('enrollment_open', true);

        if ($this->specialtyFilter) {
            $query->where('specialty_id', $this->specialtyFilter);
        }

        return $query;
    }
}
