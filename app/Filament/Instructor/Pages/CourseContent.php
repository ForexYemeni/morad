<?php

namespace App\Filament\Instructor\Pages;

use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

/**
 * إدارة محتوى الدورة (وحدات ودروس) — للمدرب المسؤول فقط.
 */
class CourseContent extends Page implements HasTable
{
    use InteractsWithTable;

    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedSquaresPlus;

    protected static ?string $navigationLabel = 'إدارة المحتوى';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.instructor.course-content';

    public ?int $courseId = null;

    public ?int $editingModuleId = null;

    public array $data = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->isInstructor() || auth()->user()?->isAdmin(), 403);

        $courseId = request()->query('courseId');

        if ($courseId !== null) {
            $this->courseId = (int) $courseId;
            $this->authorizeCourse($this->courseId);
        }

        // Initialize every state path before Alpine binds $wire/$entangle.
        // Without this, browser-typed values never reach Livewire and
        // required validation fails even when the fields look filled.
        $this->form->fill();

        if ($this->courseId !== null) {
            $this->data['newModuleCourse'] = (string) $this->courseId;
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('إضافة وحدة جديدة')
                    ->columns(3)
                    ->schema([
                        \Filament\Forms\Components\Select::make('newModuleCourse')
                            ->label('الدورة')
                            ->options(fn () => $this->getMyCourseOptions())
                            ->required()
                            ->native(true)
                            ->live()
                            ->afterStateUpdated(fn ($state) => $this->courseId = $state ? (int) $state : null),

                        TextInput::make('newModuleTitle')
                            ->label('عنوان الوحدة')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('newModulePosition')
                            ->label('الترتيب')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                    ]),
            ]);
    }

    public function addModule(): void
    {
        $state = $this->form->getState();

        $courseId = (int) ($state['newModuleCourse'] ?? $this->courseId ?? 0);
        abort_if($courseId <= 0, 422, 'اختر الدورة أولاً.');
        $this->courseId = $courseId;
        $this->authorizeCourse($courseId);

        CourseModule::create([
            'course_id' => $courseId,
            'title' => $state['newModuleTitle'],
            'position' => (int) $state['newModulePosition'],
        ]);

        Notification::make()
            ->title('تمت إضافة الوحدة')
            ->success()
            ->send();

        $this->form->fill();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getModulesQuery())
            ->columns([
                Tables\Columns\TextColumn::make('position')
                    ->label('الترتيب')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('title')
                    ->label('الوحدة')
                    ->weight('semibold'),

                Tables\Columns\TextColumn::make('lessons_count')
                    ->label('الدروس')
                    ->counts('lessons')
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('course.title')
                    ->label('الدورة')
                    ->badge()
                    ->color('gray')
                    ->limit(25),
            ])
            ->actions([
                Action::make('addLesson')
                    ->label('إضافة درس')
                    ->icon('heroicon-o-plus')
                    ->color('success')
                    ->form([
                        TextInput::make('title')->label('عنوان الدرس')->required(),
                        TextInput::make('duration_minutes')->label('المدة (دقائق)')->numeric()->default(10)->required(),
                        TextInput::make('position')->label('الترتيب')->numeric()->default(0)->required(),
                        \Filament\Forms\Components\Textarea::make('content')->label('المحتوى')->rows(3),
                        TextInput::make('video_url')->label('رابط الفيديو')->url(),
                        Toggle::make('is_free')->label('درس مجاني')->default(false),
                    ])
                    ->action(function (CourseModule $record, array $data): void {
                        $this->authorizeCourse($record->course_id);

                        Lesson::create([
                            'module_id' => $record->id,
                            'title' => $data['title'],
                            'duration_minutes' => (int) $data['duration_minutes'],
                            'position' => (int) $data['position'],
                            'content' => $data['content'] ?? null,
                            'video_url' => $data['video_url'] ?? null,
                            'is_free' => (bool) ($data['is_free'] ?? false),
                        ]);

                        Notification::make()->title('تمت إضافة الدرس')->success()->send();
                    }),

                Action::make('deleteModule')
                    ->label('حذف')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (CourseModule $record): void {
                        $this->authorizeCourse($record->course_id);
                        $record->delete();
                        Notification::make()->title('تم حذف الوحدة')->success()->send();
                    }),
            ])
            ->defaultSort('position');
    }

    private function getModulesQuery()
    {
        if ($this->courseId === null) {
            return CourseModule::whereIn('course_id', $this->getMyCourseIds())
                ->with('course')
                ->withCount('lessons');
        }

        return CourseModule::where('course_id', $this->courseId)
            ->with('course')
            ->withCount('lessons');
    }

    private function getMyCourseIds(): \Illuminate\Support\Collection
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            return Course::pluck('id');
        }

        return Course::where('instructor_id', $user->id)
            ->pluck('id')
            ->merge($user->assignedCourses()->pluck('courses.id'))
            ->unique();
    }

    private function getMyCourseOptions(): array
    {
        return Course::whereIn('id', $this->getMyCourseIds())
            ->pluck('title', 'id')
            ->mapWithKeys(fn ($title, $id) => [(string) $id => $title])
            ->toArray();
    }

    private function authorizeCourse(int $courseId): void
    {
        $course = Course::findOrFail($courseId);
        Gate::authorize('manageContent', $course);
    }
}
