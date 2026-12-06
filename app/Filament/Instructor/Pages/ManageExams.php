<?php

namespace App\Filament\Instructor\Pages;

use App\Enums\ExamQuestionType;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamQuestion;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * إدارة الاختبارات — للمدرب: إنشاء اختبارات لدوراته مع بنك أسئلة.
 */
class ManageExams extends Page implements HasTable
{
    use InteractsWithTable;

    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $navigationLabel = 'الاختبارات';

    protected static ?string $title = 'إدارة الاختبارات';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.instructor.manage-exams';

    public ?int $editingExamId = null;

    public ?array $data = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->isInstructor() || auth()->user()?->isAdmin(), 403);

        // Initialize state paths so browser bindings work on first render.
        $this->form->fill();
    }

    public function editExam(Exam $record): void
    {
        $this->editingExamId = $record->id;
        $this->form->fill();
    }

    public function cancelEdit(): void
    {
        $this->editingExamId = null;
        $this->form->fill();
    }

    /**
     * دورات المدرب الحالية (للاختيار في نموذج الإنشاء).
     */
    public function instructorCourses()
    {
        $userId = Auth::id();

        return Course::where('instructor_id', $userId)
            ->where('status', 'published')
            ->orderBy('title')
            ->pluck('title', 'id')
            ->mapWithKeys(fn ($title, $id) => [(string) $id => $title])
            ->all();
    }

    // ===== نموذج إنشاء/تعديل اختبار =====

    public function form(Schema $schema): Schema
    {
        $exam = $this->editingExamId ? Exam::findOrFail($this->editingExamId) : null;

        return $schema
            ->statePath('data')
            ->components([
                Section::make($exam ? 'تعديل الاختبار' : 'اختبار جديد')
                    ->columns(2)
                    ->schema([
                        Select::make('course_id')
                            ->label('الدورة')
                            ->options(fn () => $this->instructorCourses())
                            ->required()
                            ->default($exam?->course_id)
                            ->native(true)
                            ->live()
                            ->disabled($exam !== null && $exam->is_final)
                            ->helperText($exam?->is_final ? 'لا يمكن تغيير دورة الاختبار النهائي' : null),

                        TextInput::make('exam_title')
                            ->label('عنوان الاختبار')
                            ->required()
                            ->maxLength(255)
                            ->default($exam?->title),

                        TextInput::make('duration_minutes')
                            ->label('المدة (دقائق)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(480)
                            ->required()
                            ->default($exam?->duration_minutes ?? 30),

                        TextInput::make('pass_score')
                            ->label('درجة النجاح (%)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(100)
                            ->required()
                            ->default($exam?->pass_score ?? 60),

                        TextInput::make('max_attempts')
                            ->label('عدد المحاولات المسموحة')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(10)
                            ->required()
                            ->default($exam?->max_attempts ?? 1),

                        DateTimePicker::make('opens_at')
                            ->label('يفتح من')
                            ->seconds(false)
                            ->default($exam?->opens_at),

                        DateTimePicker::make('closes_at')
                            ->label('يغلق في')
                            ->seconds(false)
                            ->default($exam?->closes_at),

                        Checkbox::make('is_final')
                            ->label('اختبار نهائي رسمي (لإصدار الشهادة)')
                            ->default($exam?->is_final ?? false),

                        Checkbox::make('is_published')
                            ->label('منشور (متاح للطلاب)')
                            ->default($exam?->is_published ?? false),
                    ]),

                Section::make('بنك الأسئلة')
                    ->description('اختر نوع السؤال وأدخل الإجابة النموذجية. الأسئلة تُصحَّح تلقائياً.')
                    ->schema([
                        Textarea::make('description')
                            ->label('وصف الاختبار')
                            ->rows(2)
                            ->default($exam?->description),

                        Repeater::make('questions')
                            ->label('الأسئلة')
                            ->schema([
                                Select::make('type')
                                    ->label('نوع السؤال')
                                    ->options(collect(ExamQuestionType::cases())
                                        ->mapWithKeys(fn ($t) => [$t->value => $t->label()])
                                        ->toArray())
                                    ->required()
                                    ->default(ExamQuestionType::MultipleChoice->value)
                                    ->native(true)
                                    ->live(),

                                TextInput::make('question')
                                    ->label('نص السؤال')
                                    ->required()
                                    ->maxLength(1000),

                                Repeater::make('options')
                                    ->label('الخيارات (للاختيار من متعدد)')
                                    ->hidden(fn ($get) => $get('type') !== ExamQuestionType::MultipleChoice->value)
                                    ->schema([
                                        TextInput::make('value')
                                            ->label('خيار')
                                            ->required()
                                            ->maxLength(500),
                                    ])
                                    ->minItems(2)
                                    ->maxItems(6)
                                    ->defaultItems(4)
                                    ->distinct()
                                    ->hiddenLabel(),

                                TextInput::make('correct_answer')
                                    ->label('الإجابة النموذجية')
                                    ->required()
                                    ->maxLength(500)
                                    ->helperText(fn ($get) => $get('type') === ExamQuestionType::MultipleChoice->value
                                        ? 'اكتب نص الخيار الصحيح كما ورد بالضبط'
                                        : ($get('type') === ExamQuestionType::TrueFalse->value
                                            ? 'اكتب: صح أو خطأ'
                                            : 'اكتب الإجابة المقبولة (تُقارن بتطبيع عربي)')),

                                TextInput::make('points')
                                    ->label('النقاط')
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(100)
                                    ->required()
                                    ->default(1),
                            ])
                            ->columns(2)
                            ->defaultItems(1)
                            ->itemLabel(fn (array $state) => mb_substr($state['question'] ?? 'سؤال', 0, 40)),
                    ]),
            ]);
    }

    public function saveExam(): void
    {
        $data = $this->form->getState();

        $user = Auth::user();

        $exam = $this->editingExamId
            ? Exam::findOrFail($this->editingExamId)
            : new Exam();

        // التحقق من ملكية الدورة
        $course = Course::findOrFail($data['course_id']);
        abort_unless(
            $course->instructor_id === $user->id || $user->isAdmin(),
            403,
            'هذه الدورة ليست ضمن دوراتك.'
        );

        $exam->fill([
            'course_id' => $course->id,
            'creator_id' => $exam->creator_id ?? $user->id,
            'title' => $data['exam_title'],
            'description' => $data['description'] ?? null,
            'duration_minutes' => (int) $data['duration_minutes'],
            'pass_score' => (int) $data['pass_score'],
            'max_attempts' => (int) $data['max_attempts'],
            'is_final' => (bool) ($data['is_final'] ?? false),
            'is_published' => (bool) ($data['is_published'] ?? false),
            'opens_at' => $data['opens_at'] ?? null,
            'closes_at' => $data['closes_at'] ?? null,
        ]);
        $exam->save();

        // استبدال الأسئلة
        if (array_key_exists('questions', $data)) {
            $exam->questions()->delete();

            foreach ($data['questions'] as $index => $q) {
                $options = null;
                if (($q['type'] ?? '') === ExamQuestionType::MultipleChoice->value) {
                    $options = collect($q['options'] ?? [])
                        ->pluck('value')
                        ->filter(fn ($v) => filled($v))
                        ->values()
                        ->toArray();
                }

                ExamQuestion::create([
                    'exam_id' => $exam->id,
                    'type' => $q['type'],
                    'question' => $q['question'],
                    'options' => $options,
                    'correct_answer' => $q['correct_answer'],
                    'points' => (int) ($q['points'] ?? 1),
                    'position' => $index + 1,
                ]);
            }
        }

        $exam->recalculateTotalPoints();

        $this->editingExamId = null;

        Notification::make()
            ->title('تم حفظ الاختبار بنجاح')
            ->success()
            ->send();

        $this->redirect(request()->fullUrl());
    }

    // ===== جدول الاختبارات =====

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->query(Exam::with(['course', 'questions'])
                ->whereIn('course_id', $this->instructorCourseIds()))
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('الاختبار')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('course.title')
                    ->label('الدورة')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('questions_count')
                    ->label('الأسئلة')
                    ->counts('questions')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('total_points')
                    ->label('النقاط')
                    ->badge()
                    ->color('warning'),

                Tables\Columns\TextColumn::make('duration_minutes')
                    ->label('المدة')
                    ->formatStateUsing(fn ($state) => "{$state} د")
                    ->badge(),

                Tables\Columns\IconColumn::make('is_final')
                    ->label('نهائي')
                    ->boolean()
                    ->color('warning'),

                Tables\Columns\IconColumn::make('is_published')
                    ->label('منشور')
                    ->boolean()
                    ->color('success'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('أُنشئ')
                    ->dateTime('Y-m-d')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_published')
                    ->label('المنشور فقط'),
                Tables\Filters\TernaryFilter::make('is_final')
                    ->label('النهائي فقط'),
            ])
            ->actions([
                Action::make('edit')
                    ->label('تعديل')
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->action('editExam'),

                Action::make('delete')
                    ->label('حذف')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (Exam $record) {
                        $record->delete();
                        Notification::make()->title('تم حذف الاختبار')->success()->send();
                    }),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * @return array<int>
     */
    private function instructorCourseIds(): array
    {
        return Course::where('instructor_id', Auth::id())
            ->pluck('id')
            ->toArray();
    }
}
