<?php

namespace App\Filament\Student\Pages;

use App\Enums\ExamAttemptStatus;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Services\ExamGradingService;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * مشغّل الاختبار — تقديم الأسئلة مع مؤقّت وتصحيح تلقائي.
 */
class ExamPlayer extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static ?string $navigationLabel = 'مشغّل الاختبارات';

    protected static ?int $navigationSort = 6;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.student.exam-player';

    public ?Exam $exam = null;

    public ?ExamAttempt $attempt = null;

    /** @var array<int, string> إجابات الطالب المؤقتة {question_id: answer} */
    public array $answers = [];

    public ?array $data = [];

    public bool $submitted = false;

    public ?array $result = null;

    public int $secondsLeft = 0;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isStudent(), 403);

        $examId = (int) request()->query('exam', 0);
        abort_if($examId <= 0, 404, 'الاختبار غير موجود.');

        $this->exam = Exam::with(['questions', 'course'])->findOrFail($examId);
        abort_unless($this->exam->is_published, 404, 'الاختبار غير منشور.');

        $user = Auth::user();

        // استئناف محاولة جارية أو بدء جديدة
        $this->attempt = $this->exam->attempts()
            ->where('user_id', $user->id)
            ->where('status', ExamAttemptStatus::InProgress)
            ->first();

        if ($this->attempt) {
            $this->answers = $this->attempt->answers ?? [];
            if ($this->attempt->isExpired()) {
                // انتهت المهلة تلقائياً — سلّم وصحّح بالإجابات المحفوظة
                $this->submitAttempt(auto: true);
                return;
            }
        } else {
            $this->startNewAttempt();
        }

        if (!$this->submitted) {
            $this->secondsLeft = $this->attempt->secondsLeft();
        }

        // Initialize answer state paths before Alpine binds $entangle.
        $this->form->fill();

        if ($this->answers !== []) {
            $this->form->fill(['answers' => $this->answers]);
        }
    }

    private function startNewAttempt(): void
    {
        abort_unless($this->exam->isOpenNow(), 403, 'الاختبار غير متاح حالياً.');
        abort_if(
            $this->exam->attemptsLeftFor(Auth::user()) <= 0,
            403,
            'لقد استنفدت عدد المحاولات المسموح بها.'
        );

        $this->attempt = ExamAttempt::create([
            'exam_id' => $this->exam->id,
            'user_id' => Auth::id(),
            'status' => ExamAttemptStatus::InProgress,
            'started_at' => now(),
            'total_points' => $this->exam->total_points,
        ]);
    }

    // ===== نموذج الإجابات =====

    public function form(Schema $schema): Schema
    {
        if ($this->submitted || !$this->exam) {
            return $schema->components([]);
        }

        $components = [];

        foreach ($this->exam->questions as $index => $question) {
            $label = ($index + 1) . '. ' . $question->question . ' (' . $question->points . ' ن)';

            $component = match ($question->type->value) {
                'mcq' => Radio::make("answers.{$question->id}")
                    ->label($label)
                    ->options(collect($question->options)->mapWithKeys(fn ($o, $i) => [$o => $o])->toArray())
                    ->required()
                    ->columnSpanFull(),

                'true_false' => Radio::make("answers.{$question->id}")
                    ->label($label)
                    ->options(['صح' => 'صح', 'خطأ' => 'خطأ'])
                    ->required()
                    ->columnSpanFull(),

                default => Textarea::make("answers.{$question->id}")
                    ->label($label)
                    ->rows(2)
                    ->required()
                    ->columnSpanFull(),
            };

            $components[] = $component;
        }

        return $schema
            ->statePath('data')
            ->components([
            Section::make('أسئلة الاختبار')
                ->description('أجب عن جميع الأسئلة ثم اضغط تسليم. المؤقّت يُسلّم تلقائياً عند انتهاء المهلة.')
                ->schema($components)
                ->columns(1),
        ]);
    }

    public function saveAnswers(Schema $schema): void
    {
        if ($this->submitted || !$this->attempt) {
            return;
        }

        $state = $schema->getState();
        $this->answers = $state['answers'] ?? [];

        $this->attempt->update(['answers' => $this->answers]);
    }

    public function submitAttempt(bool $auto = false): void
    {
        if ($this->submitted || !$this->attempt) {
            return;
        }

        // حفظ الإجابات الحالية إن وُجدت من النموذج
        if (!$auto && isset($this->form)) {
            // الإجابات تُجمع عبر saveAnswers قبل التسليم
        }

        $this->attempt->update([
            'answers' => $this->answers,
            'status' => ExamAttemptStatus::Submitted,
            'submitted_at' => now(),
        ]);

        $grader = app(ExamGradingService::class);
        $this->result = $grader->grade($this->attempt);

        $this->submitted = true;
        $this->secondsLeft = 0;

        Notification::make()
            ->title($auto ? 'انتهت المهلة — تم التسليم تلقائياً' : 'تم تسليم الاختبار')
            ->body('نتيجتك: ' . $this->result['percentage'] . '% — ' . ($this->result['passed'] ? 'ناجح ✓' : 'راسب ✗'))
            ->success()
            ->send();
    }

    public function submitFromForm(): void
    {
        $state = $this->form->getState();
        $this->answers = $state['answers'] ?? [];
        $this->submitAttempt();
    }

    /**
     * نداء AJAX لتحديث المؤقّت — يُستدعى من الجافاسكريبت كل ثانية.
     */
    public function tick(): void
    {
        if ($this->submitted || !$this->attempt) {
            $this->secondsLeft = 0;
            return;
        }

        $this->secondsLeft = $this->attempt->secondsLeft();

        if ($this->secondsLeft <= 0) {
            $this->submitAttempt(auto: true);
        }
    }
}
