<?php

namespace App\Filament\Instructor\Pages;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\Specialty;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * إنشاء دورة جديدة للمدرب — تُحفظ كمسودة دائماً (النشر للإدارة).
 */
class CreateCourse extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedPlusCircle;

    protected static ?string $navigationLabel = 'إنشاء دورة';

    protected static ?string $title = 'إنشاء دورة جديدة';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.instructor.create-course';

    public ?array $data = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->isInstructor(), 403);
        Gate::authorize('create', Course::class);

        // Initialize every state path before Alpine binds $entangle.
        // Without this, data.detailed_description is undefined and MarkdownEditor
        // never syncs EasyMDE content → required validation always fails in the browser.
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('بيانات الدورة')
                    ->description('تُحفظ كمسودة — تنشرها الإدارة بعد اكتمال المحتوى.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('عنوان الدورة')
                            ->required()
                            ->maxLength(255),

                        Select::make('specialty_id')
                            ->label('التخصص')
                            ->options(fn () => Specialty::where('status', 'active')
                                ->pluck('name', 'id')
                                ->mapWithKeys(fn ($name, $id) => [(string) $id => $name])
                                ->all())
                            ->required()
                            ->native(true)
                            ->live(),

                        Select::make('level_id')
                            ->label('المستوى')
                            ->options(fn () => CourseLevel::orderBy('position')
                                ->pluck('name', 'id')
                                ->mapWithKeys(fn ($name, $id) => [(string) $id => $name])
                                ->all())
                            ->required()
                            ->native(true)
                            ->live(),

                        TextInput::make('hours')
                            ->label('عدد الساعات')
                            ->numeric()
                            ->minValue(1)
                            ->required()
                            ->default(10),

                        Select::make('type')
                            ->label('نوع الدورة')
                            ->options([
                                CourseType::Free->value => CourseType::Free->label(),
                                CourseType::Paid->value => CourseType::Paid->label(),
                            ])
                            ->default(CourseType::Free->value)
                            ->required()
                            ->native(true)
                            ->live()
                            ->afterStateUpdated(fn () => $this->resetErrorBag(['data.specialty_id', 'data.level_id', 'data.type'])),


                        TextInput::make('price')
                            ->label('الرسوم')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->visible(fn (callable $get) => ($get('type') ?? 'free') === CourseType::Paid->value)
                            ->required(fn (callable $get) => ($get('type') ?? 'free') === CourseType::Paid->value)
                            ->suffix('ر.ي'),
                    ]),

                Section::make('الأوصاف')
                    ->schema([
                        TextInput::make('short_description')
                            ->label('وصف مختصر')
                            ->required()
                            ->maxLength(500)
                            ->columnSpanFull(),

                        MarkdownEditor::make('detailed_description')
                            ->label('وصف تفصيلي')
                            ->required()
                            ->default('')
                            ->live()
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function createCourse(): void
    {
        Gate::authorize('create', Course::class);

        $data = $this->form->getState();
        $user = Auth::user();

        $course = Course::create([
            'title' => $data['title'],
            'short_description' => $data['short_description'],
            'detailed_description' => $data['detailed_description'],
            'specialty_id' => $data['specialty_id'],
            'level_id' => $data['level_id'],
            'instructor_id' => $user->id,
            'hours' => (int) $data['hours'],
            'type' => $data['type'] ?? CourseType::Free->value,
            'price' => ($data['type'] ?? CourseType::Free->value) === CourseType::Paid->value
                ? (float) ($data['price'] ?? 0)
                : 0,
            'status' => CourseStatus::Draft,
            'enrollment_open' => false,
        ]);

        Notification::make()
            ->title('تم إنشاء المسودة')
            ->body('دورة "' . $course->title . '" محفوظة كمسودة — أضف المحتوى ثم تنتظر نشر الإدارة.')
            ->success()
            ->send();

        $this->data = [];
        $this->resetForm();

        redirect()->to('/instructor/course-content?courseId=' . $course->id);
    }

    protected function resetForm(): void
    {
        $this->data = [];
    }
}
