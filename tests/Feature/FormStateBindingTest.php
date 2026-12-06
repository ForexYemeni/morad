<?php

namespace Tests\Feature;

use App\Enums\ExamAttemptStatus;
use App\Enums\ExamQuestionType;
use App\Models\Course;
use App\Models\CourseContent;
use App\Models\CourseLevel;
use App\Models\CourseModule;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use Database\Seeders\CourseLevelSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regression suite for the class of bugs where custom Filament Pages
 * never called form->fill() on mount, so Alpine $entangle/$wire never
 * hydrated Livewire state and "required" failed on visibly filled inputs.
 *
 * Tests deliberately avoid fillForm()/set() before asserting mount state —
 * that is the browser path.
 */
class FormStateBindingTest extends TestCase
{
    use RefreshDatabase;

    protected User $instructor;

    protected User $student;

    protected Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(CourseLevelSeeder::class);

        $instructorRole = Role::where('slug', 'instructor')->firstOrFail();
        $studentRole = Role::where('slug', 'student')->firstOrFail();

        $specialty = Specialty::firstOrCreate(
            ['name' => 'تخصص اختبار الربط'],
            ['description' => 'Binding test specialty', 'is_active' => true],
        );
        $level = CourseLevel::first();

        $this->instructor = User::factory()->create(['role_id' => $instructorRole->id]);
        $this->student = User::factory()->create(['role_id' => $studentRole->id]);

        $this->course = Course::create([
            'title' => 'دورة اختبار ربط النماذج',
            'slug' => 'form-binding-test-course-' . uniqid(),
            'short_description' => 'وصف',
            'detailed_description' => 'تفصيل',
            'instructor_id' => $this->instructor->id,
            'specialty_id' => $specialty->id,
            'level_id' => $level?->id,
            'hours' => 5,
            'type' => 'free',
            'status' => 'published',
            'price' => 0,
        ]);
    }

    /** @return array<string, mixed> */
    private function mountState(object $component): array
    {
        $state = $component->get('data');

        return is_array($state) ? $state : [];
    }

    public function test_course_content_mount_initializes_module_state_without_fill_form(): void
    {
        $this->actingAs($this->instructor);

        $component = Livewire::actingAs($this->instructor)
            ->withQueryParams(['courseId' => $this->course->id])
            ->test(\App\Filament\Instructor\Pages\CourseContent::class);

        $state = $this->mountState($component);
        $this->assertArrayHasKey('newModuleCourse', $state, 'newModuleCourse must exist after mount alone');
        $this->assertArrayHasKey('newModuleTitle', $state);
        $this->assertArrayHasKey('newModulePosition', $state);
        $this->assertEquals((string) $this->course->id, $state['newModuleCourse']);
    }

    public function test_course_content_rendered_html_binds_all_module_paths(): void
    {
        $this->actingAs($this->instructor);

        $html = $this->get('/instructor/course-content?courseId=' . $this->course->id)->getContent();

        $this->assertStringContainsString('data.newModuleCourse', $html);
        $this->assertStringContainsString('data.newModuleTitle', $html);
        $this->assertStringContainsString('data.newModulePosition', $html);
        // Select must be native so options are real <option> values (class of 8b73be6).
        $this->assertStringContainsString('<select', $html);
        // native(true) renders a real <option> list bound to data.newModuleCourse
        $this->assertStringContainsString('data.newModuleCourse', $html);
    }

    public function test_course_content_add_module_works_without_prior_fill_form(): void
    {
        $this->actingAs($this->instructor);

        // Browser path: mount only, then type into fields (set mirrors Alpine writes).
        Livewire::actingAs($this->instructor)
            ->withQueryParams(['courseId' => $this->course->id])
            ->test(\App\Filament\Instructor\Pages\CourseContent::class)
            ->set('data.newModuleTitle', 'وحدة من المتصفح')
            ->set('data.newModulePosition', '2')
            ->call('addModule')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('course_modules', [
            'course_id' => $this->course->id,
            'title' => 'وحدة من المتصفح',
        ]);
    }

    public function test_manage_exams_mount_initializes_save_state_without_fill_form(): void
    {
        $this->actingAs($this->instructor);

        $component = Livewire::actingAs($this->instructor)
            ->test(\App\Filament\Instructor\Pages\ManageExams::class);
        $state = $this->mountState($component);

        foreach (['course_id', 'exam_title', 'duration_minutes', 'pass_score', 'max_attempts', 'opens_at', 'closes_at'] as $key) {
            $this->assertArrayHasKey($key, $state, "data.{$key} must exist after mount alone");
        }
    }

    public function test_manage_exams_save_exam_works_without_prior_fill_form(): void
    {
        $this->actingAs($this->instructor);

        // Browser path: mount only, then type values with set() — never fillForm().
        Livewire::actingAs($this->instructor)
            ->test(\App\Filament\Instructor\Pages\ManageExams::class)
            ->set('data.course_id', (string) $this->course->id)
            ->set('data.exam_title', 'امتحان بدون fillForm')
            ->set('data.duration_minutes', '10')
            ->set('data.pass_score', '70')
            ->set('data.max_attempts', '1')
            ->set('data.questions', [
                [
                    'type' => 'mcq',
                    'question' => 'سؤال من المتصفح؟',
                    'options' => [
                        ['value' => 'أ'],
                        ['value' => 'ب'],
                    ],
                    'correct_answer' => 'أ',
                    'points' => 1,
                ],
            ])
            ->call('saveExam')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('exams', [
            'course_id' => $this->course->id,
            'title' => 'امتحان بدون fillForm',
        ]);
    }

    public function test_manage_exams_edit_exam_refills_state(): void
    {
        $this->actingAs($this->instructor);

        $exam = Exam::create([
            'course_id' => $this->course->id,
            'creator_id' => $this->instructor->id,
            'title' => 'امتحان قديم',
            'duration_minutes' => 15,
            'pass_score' => 60,
            'max_attempts' => 1,
            'is_published' => true,
        ]);

        $component = Livewire::actingAs($this->instructor)
            ->test(\App\Filament\Instructor\Pages\ManageExams::class)
            ->call('editExam', $exam->id);

        $state = $this->mountState($component);
        $this->assertEquals($exam->id, $state['course_id'] ?? null);
        $this->assertEquals('امتحان قديم', $state['exam_title'] ?? null);
        $this->assertEquals($exam->id, $component->get('editingExamId'));
    }

    public function test_student_progress_mount_has_course_id_bound(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::where('slug', 'admin')->first()->id,
        ]);
        $this->actingAs($admin);

        $component = Livewire::actingAs($admin)->test(\App\Filament\Pages\StudentProgress::class);
        // No statePath: state lives on the public courseId property.
        $this->assertNull($component->get('courseId'));

        $html = $this->get('/admin/student-progress')->assertOk()->getContent();
        $this->assertStringContainsString('wire:model', $html);
        $this->assertStringContainsString('courseId', $html);
    }

    public function test_telegram_settings_mount_seeds_all_state_keys(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::where('slug', 'admin')->first()->id,
        ]);
        $this->actingAs($admin);

        $component = Livewire::actingAs($admin)->test(\App\Filament\Pages\TelegramSettings::class);
        $state = $this->mountState($component);

        $this->assertArrayHasKey('bot_token', $state);
        $this->assertArrayHasKey('bot_username', $state);
    }

    public function test_exam_player_mount_initializes_answer_paths_without_fill_form(): void
    {
        $exam = Exam::create([
            'course_id' => $this->course->id,
            'creator_id' => $this->instructor->id,
            'title' => 'امتحان الطالب',
            'duration_minutes' => 30,
            'pass_score' => 70,
            'max_attempts' => 3,
            'is_published' => true,
        ]);

        $question = ExamQuestion::create([
            'exam_id' => $exam->id,
            'question' => 'ما هو 1+1؟',
            'type' => ExamQuestionType::MultipleChoice,
            'options' => ['1', '2'],
            'correct_answer' => '2',
            'position' => 1,
        ]);

        $this->actingAs($this->student);

        $component = Livewire::withQueryParams(['exam' => $exam->id])
            ->test(\App\Filament\Student\Pages\ExamPlayer::class);

        $state = $this->mountState($component);
        $this->assertArrayHasKey('answers', $state, 'answers path must exist after mount alone');
        $this->assertArrayHasKey((string) $question->id, $state['answers']);
        $this->assertNull($state['answers'][(string) $question->id]);
    }

    public function test_exam_player_submit_answers_without_prior_fill_form(): void
    {
        $exam = Exam::create([
            'course_id' => $this->course->id,
            'creator_id' => $this->instructor->id,
            'title' => 'امتحان إجابة',
            'duration_minutes' => 30,
            'pass_score' => 70,
            'max_attempts' => 3,
            'is_published' => true,
        ]);

        $question = ExamQuestion::create([
            'exam_id' => $exam->id,
            'question' => 'اختر 2',
            'type' => ExamQuestionType::MultipleChoice,
            'options' => ['1', '2'],
            'correct_answer' => '2',
            'position' => 1,
        ]);

        $this->actingAs($this->student);

        // Mount creates the in-progress attempt itself (browser path: no fillForm).
        Livewire::withQueryParams(['exam' => $exam->id])
            ->test(\App\Filament\Student\Pages\ExamPlayer::class)
            ->set('data.answers.' . $question->id, '2')
            ->call('submitFromForm')
            ->assertHasNoErrors();

        $attempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('user_id', $this->student->id)
            ->firstOrFail();
        $this->assertEquals(ExamAttemptStatus::Graded, $attempt->status);
        $answers = $attempt->answers ?? [];
        $this->assertEquals('2', $answers[$question->id] ?? $answers[(string) $question->id] ?? null);
    }

    public function test_pay_course_mount_initializes_wallet_state_without_fill_form(): void
    {
        $course = Course::create([
            'title' => 'دورة مدفوعة ربط',
            'slug' => 'pay-binding-' . uniqid(),
            'short_description' => 'وصف',
            'detailed_description' => 'تفصيل',
            'instructor_id' => $this->instructor->id,
            'specialty_id' => Specialty::first()->id,
            'level_id' => CourseLevel::first()?->id,
            'hours' => 5,
            'type' => 'paid',
            'status' => 'published',
            'price' => 5000,
        ]);

        $this->actingAs($this->student);

        $component = Livewire::withQueryParams(['courseId' => $course->id])
            ->test(\App\Filament\Student\Pages\PayCourse::class);

        $state = $this->mountState($component);
        $this->assertArrayHasKey('wallet_id', $state);
        $this->assertArrayHasKey('notes', $state);
        $this->assertArrayHasKey('receipt', $state);
        $this->assertEquals(5000, $state['amount']);
    }

    public function test_pay_course_without_course_id_still_initializes_state(): void
    {
        $this->actingAs($this->student);

        $component = Livewire::actingAs($this->student)
            ->test(\App\Filament\Student\Pages\PayCourse::class);
        $state = $this->mountState($component);

        $this->assertArrayHasKey('wallet_id', $state);
        $this->assertArrayHasKey('notes', $state);
        $this->assertArrayHasKey('receipt', $state);
    }

    public function test_create_course_still_initializes_all_paths(): void
    {
        $this->actingAs($this->instructor);

        $component = Livewire::actingAs($this->instructor)
            ->test(\App\Filament\Instructor\Pages\CreateCourse::class);
        $state = $this->mountState($component);

        foreach (['title', 'short_description', 'detailed_description', 'specialty_id', 'level_id', 'type', 'hours', 'price'] as $key) {
            $this->assertArrayHasKey($key, $state, "data.{$key} must exist after mount alone");
        }
    }

    public function test_review_payment_page_has_no_custom_form(): void
    {
        // ReviewPayment is a confirmation-only page (no form schema).
        // Guard: if someone adds a form later, they must add fill() too.
        $reflection = new \ReflectionClass(\App\Filament\Resources\Payments\Pages\ReviewPayment::class);
        $this->assertFalse(
            $reflection->hasMethod('form'),
            'ReviewPayment must not grow a form without mount fill() — see FormStateBindingTest',
        );
    }
}
