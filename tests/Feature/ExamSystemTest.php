<?php

namespace Tests\Feature;

use App\Enums\ExamAttemptStatus;
use App\Enums\ExamQuestionType;
use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\Specialty;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\Role;
use App\Models\User;
use App\Services\ExamGradingService;
use Database\Seeders\CourseLevelSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExamSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $instructor;

    protected User $student;

    protected Course $course;

    protected Exam $exam;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(CourseLevelSeeder::class);

        $this->instructor = User::factory()->create([
            'role_id' => Role::where('slug', 'instructor')->first()->id,
        ]);

        $this->student = User::factory()->create([
            'role_id' => Role::where('slug', 'student')->first()->id,
        ]);

        $specialty = Specialty::create(['name' => 'تمريض', 'slug' => 'nurs-' . uniqid()]);
        $this->course = Course::create([
            'title' => 'دورة الاختبارات',
            'slug' => 'exam-course-' . uniqid(),
            'short_description' => 'وصف',
            'detailed_description' => 'تفصيل',
            'specialty_id' => $specialty->id,
            'level_id' => CourseLevel::first()->id,
            'instructor_id' => $this->instructor->id,
            'hours' => 5,
            'status' => 'published',
        ]);

        // تسجيل الطالب في الدورة
        Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => 'approved',
        ]);

        $this->exam = Exam::create([
            'course_id' => $this->course->id,
            'creator_id' => $this->instructor->id,
            'title' => 'اختبار أساسيات التمريض',
            'duration_minutes' => 15,
            'pass_score' => 60,
            'max_attempts' => 2,
            'is_final' => false,
            'is_published' => true,
        ]);

        ExamQuestion::create([
            'exam_id' => $this->exam->id,
            'type' => ExamQuestionType::MultipleChoice,
            'question' => 'ما هي درجة الحرارة الطبيعية للجسم؟',
            'options' => ['36.5-37.5', '35-36', '38-39', '39-40'],
            'correct_answer' => '36.5-37.5',
            'points' => 2,
            'position' => 1,
        ]);

        ExamQuestion::create([
            'exam_id' => $this->exam->id,
            'type' => ExamQuestionType::TrueFalse,
            'question' => 'غسل اليدين يمنع العدوى',
            'options' => null,
            'correct_answer' => 'صح',
            'points' => 1,
            'position' => 2,
        ]);

        $this->exam->recalculateTotalPoints();
    }

    // ===== الجداول والنموذج =====

    public function test_exam_created_with_questions_and_total_points(): void
    {
        $this->assertDatabaseHas('exams', [
            'id' => $this->exam->id,
            'course_id' => $this->course->id,
            'is_published' => true,
        ]);

        $this->assertSame(2, $this->exam->questions()->count());
        $this->assertSame(3, $this->exam->total_points);
    }

    public function test_is_open_now_respects_window(): void
    {
        $this->assertTrue($this->exam->isOpenNow());

        $this->exam->update(['closes_at' => now()->subMinute()]);
        $this->assertFalse($this->exam->isOpenNow());

        $this->exam->update(['closes_at' => now()->addHour(), 'opens_at' => now()->addHour()]);
        $this->assertFalse($this->exam->isOpenNow());
    }

    public function test_attempts_left_counts_only_submitted(): void
    {
        $this->assertSame(2, $this->exam->attemptsLeftFor($this->student));

        ExamAttempt::create([
            'exam_id' => $this->exam->id,
            'user_id' => $this->student->id,
            'status' => ExamAttemptStatus::Graded,
            'started_at' => now()->subMinutes(10),
            'submitted_at' => now()->subMinutes(5),
        ]);

        $this->assertSame(1, $this->exam->attemptsLeftFor($this->student));
    }

    // ===== التصحيح التلقائي =====

    public function test_auto_grading_correct_answers(): void
    {
        $attempt = ExamAttempt::create([
            'exam_id' => $this->exam->id,
            'user_id' => $this->student->id,
            'status' => ExamAttemptStatus::Submitted,
            'started_at' => now()->subMinutes(5),
            'answers' => [
                1 => '36.5-37.5',
                2 => 'صح',
            ],
        ]);

        $result = app(ExamGradingService::class)->grade($attempt);

        $this->assertSame(3, $result['score']);
        $this->assertSame(3, $result['total']);
        $this->assertSame(100, $result['percentage']);
        $this->assertTrue($result['passed']);
        $this->assertSame(ExamAttemptStatus::Graded, $attempt->fresh()->status);
    }

    public function test_auto_grading_partial_answers(): void
    {
        $attempt = ExamAttempt::create([
            'exam_id' => $this->exam->id,
            'user_id' => $this->student->id,
            'status' => ExamAttemptStatus::Submitted,
            'started_at' => now()->subMinutes(5),
            'answers' => [
                1 => '36.5-37.5', // صحيحة (2 نقطة)
                2 => 'خطأ',       // خاطئة (0)
            ],
        ]);

        $result = app(ExamGradingService::class)->grade($attempt);

        $this->assertSame(2, $result['score']);
        $this->assertSame(67, $result['percentage']); // round(2/3*100)
        $this->assertTrue($result['passed']); // 67 >= 60
    }

    public function test_auto_grading_fail_below_pass_score(): void
    {
        $attempt = ExamAttempt::create([
            'exam_id' => $this->exam->id,
            'user_id' => $this->student->id,
            'status' => ExamAttemptStatus::Submitted,
            'started_at' => now()->subMinutes(5),
            'answers' => [
                1 => 'خاطئ تماماً',
                2 => 'خطأ',
            ],
        ]);

        $result = app(ExamGradingService::class)->grade($attempt);

        $this->assertSame(0, $result['score']);
        $this->assertSame(0, $result['percentage']);
        $this->assertFalse($result['passed']);
    }

    public function test_arabic_normalization_in_short_answers(): void
    {
        $q = ExamQuestion::create([
            'exam_id' => $this->exam->id,
            'type' => ExamQuestionType::ShortText,
            'question' => 'اكتب كلمة: مرحباً',
            'correct_answer' => 'مرحبا',
            'points' => 1,
            'position' => 3,
        ]);

        // اختلاف الهمة والتطبيع
        $this->assertTrue($q->isCorrect('مَرْحَبًا'));
        $this->assertTrue($q->isCorrect('  مرحبا  '));
        $this->assertFalse($q->isCorrect('وداعاً'));
        $this->assertFalse($q->isCorrect(null));
        $this->assertFalse($q->isCorrect(''));
    }

    // ===== واجهة المدرب =====

    public function test_instructor_can_view_manage_exams_page(): void
    {
        $this->actingAs($this->instructor)
            ->get('/instructor/manage-exams')
            ->assertOk()
            ->assertSee('إدارة الاختبارات');
    }

    public function test_student_cannot_view_manage_exams_page(): void
    {
        $this->actingAs($this->student)
            ->get('/instructor/manage-exams')
            ->assertForbidden();
    }

    public function test_instructor_can_create_exam_via_livewire(): void
    {
        Livewire::actingAs($this->instructor)
            ->test(\App\Filament\Instructor\Pages\ManageExams::class)
            ->fillForm([
                'course_id' => $this->course->id,
                'exam_title' => 'اختبار جديد',
                'duration_minutes' => 20,
                'pass_score' => 50,
                'max_attempts' => 1,
                'is_published' => true,
                'questions' => [
                    [
                        'type' => 'mcq',
                        'question' => 'سؤال تجريبي؟',
                        'options' => [
                            ['value' => 'أ'],
                            ['value' => 'ب'],
                            ['value' => 'ج'],
                            ['value' => 'د'],
                        ],
                        'correct_answer' => 'أ',
                        'points' => 5,
                    ],
                ],
            ])
            ->assertFormSet(['course_id' => $this->course->id, 'exam_title' => 'اختبار جديد'])
            ->call('saveExam')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('exams', [
            'title' => 'اختبار جديد',
            'course_id' => $this->course->id,
            'creator_id' => $this->instructor->id,
        ]);

        $newExam = Exam::where('title', 'اختبار جديد')->first();
        $this->assertNotNull($newExam);
        $this->assertSame(1, $newExam->questions()->count());
        $this->assertSame(5, $newExam->total_points);
    }

    public function test_instructor_cannot_create_exam_on_foreign_course(): void
    {
        $otherInstructor = User::factory()->create([
            'role_id' => Role::where('slug', 'instructor')->first()->id,
        ]);

        $foreignCourse = Course::create([
            'title' => 'دورة أجنبية',
            'slug' => 'foreign-' . uniqid(),
            'short_description' => 'وصف',
            'detailed_description' => 'تفصيل',
            'specialty_id' => $this->course->specialty_id,
            'level_id' => $this->course->level_id,
            'instructor_id' => $otherInstructor->id,
            'hours' => 5,
            'status' => 'published',
        ]);

        Livewire::actingAs($this->instructor)
            ->test(\App\Filament\Instructor\Pages\ManageExams::class)
            ->fillForm([
                'course_id' => $foreignCourse->id,
                'exam_title' => 'محاولة اختراق',
                'duration_minutes' => 10,
                'pass_score' => 60,
                'max_attempts' => 1,
                'questions' => [],
            ])
            ->call('saveExam');

        // يجب ألّا يُنشأ اختبار على دورة أجنبية (يُرفض عبر 403 داخلي)
        $this->assertDatabaseMissing('exams', [
            'title' => 'محاولة اختراق',
            'course_id' => $foreignCourse->id,
        ]);
    }

    // ===== واجهة الطالب =====

    public function test_student_can_view_my_exams_page(): void
    {
        $this->actingAs($this->student)
            ->get('/student/my-exams')
            ->assertOk()
            ->assertSee('اختباراتي')
            ->assertSee('اختبار أساسيات التمريض');
    }

    public function test_student_without_enrollment_cannot_see_exam(): void
    {
        $outsider = User::factory()->create([
            'role_id' => Role::where('slug', 'student')->first()->id,
        ]);

        $this->actingAs($outsider)
            ->get('/student/my-exams')
            ->assertOk()
            ->assertDontSee('اختبار أساسيات التمريض');
    }

    public function test_unpublished_exam_hidden_from_students(): void
    {
        $this->exam->update(['is_published' => false]);

        $this->actingAs($this->student)
            ->get('/student/my-exams')
            ->assertOk()
            ->assertDontSee('اختبار أساسيات التمريض');
    }

    public function test_student_can_open_exam_player(): void
    {
        $this->actingAs($this->student)
            ->get('/student/exam-player?exam=' . $this->exam->id)
            ->assertOk()
            ->assertSee('اختبار أساسيات التمريض')
            ->assertSee('ما هي درجة الحرارة الطبيعية للجسم؟');
    }

    public function test_exam_player_creates_in_progress_attempt(): void
    {
        $this->actingAs($this->student)
            ->get('/student/exam-player?exam=' . $this->exam->id)
            ->assertOk();

        $this->assertDatabaseHas('exam_attempts', [
            'exam_id' => $this->exam->id,
            'user_id' => $this->student->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_student_cannot_start_exam_twice_simultaneously(): void
    {
        // محاولة جارية موجودة
        ExamAttempt::create([
            'exam_id' => $this->exam->id,
            'user_id' => $this->student->id,
            'status' => ExamAttemptStatus::InProgress,
            'started_at' => now(),
        ]);

        $this->actingAs($this->student)
            ->get('/student/exam-player?exam=' . $this->exam->id)
            ->assertOk();

        // لا تُنشأ محاولة ثانية
        $this->assertSame(1, ExamAttempt::where('exam_id', $this->exam->id)
            ->where('user_id', $this->student->id)
            ->count());
    }

    public function test_student_cannot_start_exam_when_attempts_exhausted(): void
    {
        $this->exam->update(['max_attempts' => 1]);

        ExamAttempt::create([
            'exam_id' => $this->exam->id,
            'user_id' => $this->student->id,
            'status' => ExamAttemptStatus::Graded,
            'started_at' => now()->subMinutes(20),
            'submitted_at' => now()->subMinutes(15),
            'percentage' => 80,
        ]);

        $this->actingAs($this->student)
            ->get('/student/exam-player?exam=' . $this->exam->id)
            ->assertForbidden();
    }

    public function test_student_cannot_open_unpublished_exam(): void
    {
        $this->exam->update(['is_published' => false]);

        $this->actingAs($this->student)
            ->get('/student/exam-player?exam=' . $this->exam->id)
            ->assertNotFound();
    }

    public function test_full_exam_submission_flow_via_livewire(): void
    {
        // فتح الاختبار (ينشئ محاولة)
        $this->actingAs($this->student)
            ->get('/student/exam-player?exam=' . $this->exam->id)
            ->assertOk();

        $attempt = ExamAttempt::where('exam_id', $this->exam->id)
            ->where('user_id', $this->student->id)
            ->first();
        $this->assertNotNull($attempt);
        $this->assertSame(ExamAttemptStatus::InProgress, $attempt->status);

        // التقديم عبر Livewire
        Livewire::actingAs($this->student)
            ->withQueryParams(['exam' => $this->exam->id])
            ->test(\App\Filament\Student\Pages\ExamPlayer::class)
            ->fillForm([
                'answers' => [
                    1 => '36.5-37.5',
                    2 => 'صح',
                ],
            ])
            ->call('submitFromForm')
            ->assertSet('submitted', true);

        $attempt->refresh();
        $this->assertSame(ExamAttemptStatus::Graded, $attempt->status);
        $this->assertSame(100, $attempt->percentage);
        $this->assertTrue($attempt->passed);
        $this->assertNotNull($attempt->submitted_at);
    }

    public function test_expired_attempt_auto_submits_on_open(): void
    {
        $attempt = ExamAttempt::create([
            'exam_id' => $this->exam->id,
            'user_id' => $this->student->id,
            'status' => ExamAttemptStatus::InProgress,
            'started_at' => now()->subMinutes(20), // المهلة 15 دقيقة => منتهية
            'answers' => [1 => '36.5-37.5', 2 => 'خطأ'],
        ]);

        $this->actingAs($this->student)
            ->get('/student/exam-player?exam=' . $this->exam->id)
            ->assertOk();

        $attempt->refresh();
        $this->assertSame(ExamAttemptStatus::Graded, $attempt->status);
        $this->assertSame(67, $attempt->percentage);
    }

    public function test_guest_cannot_access_exam_pages(): void
    {
        $this->get('/student/my-exams')->assertRedirect();
        $this->get('/student/exam-player?exam=' . $this->exam->id)->assertRedirect();
        $this->get('/student/exams/' . $this->exam->id)->assertRedirect();
    }

    public function test_instructor_cannot_take_exam(): void
    {
        $this->actingAs($this->instructor)
            ->get('/student/exam-player?exam=' . $this->exam->id)
            ->assertForbidden();
    }

    // ===== المسارات المُسمّاة =====

    public function test_named_routes_resolve(): void
    {
        $this->actingAs($this->student);

        $this->get(route('filament.student.pages.my-exams'))->assertOk();
        $this->get(route('student.exams.take', $this->exam->id))
            ->assertRedirect('/student/exam-player?exam=' . $this->exam->id);
    }

    // ===== مهلة المحاولة =====

    public function test_seconds_left_decreases_with_time(): void
    {
        $attempt = ExamAttempt::create([
            'exam_id' => $this->exam->id,
            'user_id' => $this->student->id,
            'status' => ExamAttemptStatus::InProgress,
            'started_at' => now()->subMinutes(5), // من أصل 15 => 10 دقائق متبقية
        ]);

        $left = $attempt->secondsLeft();
        $this->assertGreaterThan(590, $left);
        $this->assertLessThanOrEqual(600, $left);
        $this->assertFalse($attempt->isExpired());
    }
}
