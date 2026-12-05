<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use App\Services\CertificateService;
use App\Services\ExamGradingService;
use Database\Seeders\CourseLevelSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateTest extends TestCase
{
    use RefreshDatabase;

    protected User $student;

    protected Course $course;

    protected Exam $finalExam;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(CourseLevelSeeder::class);

        $this->student = User::factory()->create([
            'role_id' => Role::where('slug', 'student')->first()->id,
        ]);

        $instructor = User::factory()->create([
            'role_id' => Role::where('slug', 'instructor')->first()->id,
        ]);

        $specialty = Specialty::create(['name' => 'تمريض', 'slug' => 'nurs-' . uniqid()]);
        $this->course = Course::create([
            'title' => 'أساسيات التمريض',
            'slug' => 'nf-' . uniqid(),
            'short_description' => 'وصف',
            'detailed_description' => 'تفصيل',
            'specialty_id' => $specialty->id,
            'level_id' => CourseLevel::first()->id,
            'instructor_id' => $instructor->id,
            'hours' => 10,
            'status' => 'published',
        ]);

        $this->finalExam = Exam::create([
            'course_id' => $this->course->id,
            'creator_id' => $instructor->id,
            'title' => 'الاختبار النهائي',
            'duration_minutes' => 30,
            'pass_score' => 60,
            'max_attempts' => 3,
            'is_final' => true,
            'is_published' => true,
        ]);

        ExamQuestion::create([
            'exam_id' => $this->finalExam->id,
            'type' => 'mcq',
            'question' => 'سؤال نهائي؟',
            'options' => ['أ', 'ب'],
            'correct_answer' => 'أ',
            'points' => 1,
            'position' => 1,
        ]);

        $this->finalExam->recalculateTotalPoints();
    }

    // ===== الإصدار =====

    public function test_serial_format_is_unique(): void
    {
        $s1 = Certificate::generateSerial();
        $s2 = Certificate::generateSerial();

        $this->assertMatchesRegularExpression('/^MORAD-[A-F0-9]{6}-[A-F0-9]{6}$/', $s1);
        $this->assertNotSame($s1, $s2);
    }

    public function test_issue_certificate_for_passed_final_exam(): void
    {
        $attempt = ExamAttempt::create([
            'exam_id' => $this->finalExam->id,
            'user_id' => $this->student->id,
            'status' => 'submitted',
            'started_at' => now()->subMinutes(10),
            'answers' => [1 => 'أ'],
        ]);

        app(ExamGradingService::class)->grade($attempt);

        $cert = Certificate::where('user_id', $this->student->id)
            ->where('course_id', $this->course->id)
            ->first();

        $this->assertNotNull($cert, 'شهادة يجب أن تُصدر تلقائياً بعد النجاح في النهائي');
        $this->assertSame('أساسيات التمريض', $cert->course_title);
        $this->assertSame($this->student->name, $cert->student_name);
        $this->assertSame(100, (int) $cert->final_score);
        $this->assertNull($cert->revoked_at);
        $this->assertTrue($cert->isValid());
    }

    public function test_no_certificate_when_failed(): void
    {
        $attempt = ExamAttempt::create([
            'exam_id' => $this->finalExam->id,
            'user_id' => $this->student->id,
            'status' => 'submitted',
            'started_at' => now()->subMinutes(10),
            'answers' => [1 => 'ب'], // خاطئة
        ]);

        app(ExamGradingService::class)->grade($attempt);

        $this->assertDatabaseCount('certificates', 0);
    }

    public function test_no_certificate_for_non_final_exam(): void
    {
        $this->finalExam->update(['is_final' => false]);

        $attempt = ExamAttempt::create([
            'exam_id' => $this->finalExam->id,
            'user_id' => $this->student->id,
            'status' => 'submitted',
            'started_at' => now()->subMinutes(10),
            'answers' => [1 => 'أ'],
        ]);

        app(ExamGradingService::class)->grade($attempt);

        $this->assertDatabaseCount('certificates', 0);
    }

    public function test_duplicate_issue_returns_existing_certificate(): void
    {
        $attempt = ExamAttempt::create([
            'exam_id' => $this->finalExam->id,
            'user_id' => $this->student->id,
            'status' => 'graded',
            'started_at' => now()->subMinutes(20),
            'submitted_at' => now()->subMinutes(15),
            'percentage' => 100,
            'passed' => true,
        ]);

        $service = app(CertificateService::class);
        $c1 = $service->issue($this->student, $this->course, $attempt);
        $c2 = $service->issue($this->student, $this->course, $attempt);

        $this->assertSame($c1->id, $c2->id, 'لا تُصدر شهادتان لنفس الطالب والدورة');
        $this->assertSame(1, Certificate::count());
    }

    public function test_issue_rejects_failed_attempt(): void
    {
        $attempt = ExamAttempt::create([
            'exam_id' => $this->finalExam->id,
            'user_id' => $this->student->id,
            'status' => 'graded',
            'started_at' => now()->subMinutes(20),
            'percentage' => 40,
            'passed' => false,
        ]);

        try {
            app(CertificateService::class)->issue($this->student, $this->course, $attempt);
            $this->fail('يجب أن يُرفض إصدار شهادة لغير ناجح');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
    }

    // ===== صفحة التحقق العامة =====

    public function test_verify_page_shows_valid_certificate(): void
    {
        $cert = Certificate::create([
            'serial' => 'MORAD-ABC123-DEF456',
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'student_name' => $this->student->name,
            'course_title' => 'أساسيات التمريض',
            'final_score' => 95,
            'issued_at' => now(),
        ]);

        $response = $this->get('/verify/MORAD-ABC123-DEF456');
        $response->assertOk();
        $response->assertSee('شهادة صحيحة وسارية');
        $response->assertSee($this->student->name);
        $response->assertSee('أساسيات التمريض');
        $response->assertSee('MORAD-ABC123-DEF456');
    }

    public function test_verify_page_shows_not_found_for_unknown_serial(): void
    {
        $response = $this->get('/verify/MORAD-XXXXXX-XXXXXX');
        $response->assertOk();
        $response->assertSee('لا توجد شهادة بهذا الرقم');
    }

    public function test_verify_page_shows_revoked_certificate(): void
    {
        $cert = Certificate::create([
            'serial' => 'MORAD-REVOKED-000001',
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'student_name' => $this->student->name,
            'course_title' => 'دورة',
            'final_score' => 80,
            'issued_at' => now()->subMonth(),
            'revoked_at' => now(),
            'revocation_reason' => 'مخالفة شروط الاستخدام',
        ]);

        $response = $this->get('/verify/MORAD-REVOKED-000001');
        $response->assertOk();
        $response->assertSee('شهادة ملغاة');
        $response->assertSee('مخالفة شروط الاستخدام');
    }

    public function test_verify_page_is_public_without_auth(): void
    {
        $this->get('/verify/MORAD-ANYTHING')->assertOk();
    }

    // ===== الإلغاء =====

    public function test_revoke_certificate(): void
    {
        $cert = Certificate::create([
            'serial' => 'MORAD-TO-REVOKE-01',
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'student_name' => 'طالب',
            'course_title' => 'دورة',
            'final_score' => 90,
            'issued_at' => now(),
        ]);

        app(CertificateService::class)->revoke($cert, 'سبب الاختبار');

        $cert->refresh();
        $this->assertFalse($cert->isValid());
        $this->assertSame('سبب الاختبار', $cert->revocation_reason);
        $this->assertNotNull($cert->revoked_at);
    }

    // ===== توليد PDF =====

    public function test_generate_pdf_creates_file(): void
    {
        $cert = Certificate::create([
            'serial' => 'MORAD-PDF-TEST-01',
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'student_name' => $this->student->name,
            'course_title' => 'أساسيات التمريض',
            'final_score' => 88,
            'issued_at' => now(),
        ]);

        $path = app(CertificateService::class)->generatePdf($cert);

        $this->assertNotNull($path);
        $this->assertStringEndsWith('certificates/MORAD-PDF-TEST-01.pdf', $path);
        $this->assertFileExists($path);
        $this->assertGreaterThan(1000, filesize($path), 'PDF يجب ألا يكون فارغاً');

        // التحقق من أن الملف PDF حقيقي
        $head = file_get_contents($path, false, null, 0, 5);
        $this->assertSame('%PDF-', $head);
    }

    public function test_download_revoked_certificate_is_denied(): void
    {
        $cert = Certificate::create([
            'serial' => 'MORAD-REVOKED-DL',
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'student_name' => 'طالب',
            'course_title' => 'دورة',
            'final_score' => 70,
            'issued_at' => now(),
            'revoked_at' => now(),
        ]);

        $this->get('/verify/MORAD-REVOKED-DL/download')->assertStatus(410);
    }

    public function test_download_valid_certificate_returns_pdf(): void
    {
        $cert = Certificate::create([
            'serial' => 'MORAD-DL-OK-0001',
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'student_name' => $this->student->name,
            'course_title' => 'أساسيات التمريض',
            'final_score' => 92,
            'issued_at' => now(),
        ]);

        $response = $this->get('/verify/MORAD-DL-OK-0001/download');
        $response->assertOk();
        $this->assertStringContainsString('pdf', $response->headers->get('content-type'));
    }

    // ===== صفحة شهاداتي =====

    public function test_student_can_view_my_certificates_page(): void
    {
        Certificate::create([
            'serial' => 'MORAD-PAGE-TEST-1',
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'student_name' => $this->student->name,
            'course_title' => 'أساسيات التمريض',
            'final_score' => 91,
            'issued_at' => now(),
        ]);

        $this->actingAs($this->student)
            ->get('/student/my-certificates')
            ->assertOk()
            ->assertSee('شهاداتي')
            ->assertSee('أساسيات التمريض')
            ->assertSee('MORAD-PAGE-TEST-1');
    }

    public function test_guest_cannot_access_my_certificates(): void
    {
        $this->get('/student/my-certificates')->assertRedirect();
    }

    public function test_instructor_cannot_access_my_certificates(): void
    {
        $instructor = User::factory()->create([
            'role_id' => Role::where('slug', 'instructor')->first()->id,
        ]);

        $this->actingAs($instructor)
            ->get('/student/my-certificates')
            ->assertForbidden();
    }
}
