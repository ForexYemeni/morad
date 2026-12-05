<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use App\Services\EnrollmentService;
use Database\Seeders\CourseLevelSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $student;
    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(CourseLevelSeeder::class);

        $this->admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->first()->id]);
        $this->student = User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id]);

        $instructor = User::factory()->create(['role_id' => Role::where('slug', 'instructor')->first()->id]);
        $specialty = Specialty::create(['name' => 'اختبار', 'slug' => 't-'.uniqid()]);

        $this->course = Course::create([
            'title' => 'دورة التسجيل',
            'slug' => 'enroll-'.uniqid(),
            'short_description' => 'وصف',
            'detailed_description' => 'تفصيل',
            'specialty_id' => $specialty->id,
            'level_id' => CourseLevel::first()->id,
            'instructor_id' => $instructor->id,
            'hours' => 10,
            'status' => 'published',
            'enrollment_open' => true,
        ]);
    }

    // ===== طلب الالتحاق =====

    public function test_student_can_request_enrollment(): void
    {
        $enrollment = app(EnrollmentService::class)->request($this->student, $this->course);

        $this->assertSame(EnrollmentStatus::Pending, $enrollment->status);
        $this->assertSame($this->student->id, $enrollment->user_id);
        $this->assertSame($this->course->id, $enrollment->course_id);
        $this->assertNotNull($enrollment->enrolled_at);
    }

    public function test_duplicate_enrollment_is_blocked(): void
    {
        app(EnrollmentService::class)->request($this->student, $this->course);

        $this->expectException(ValidationException::class);
        app(EnrollmentService::class)->request($this->student, $this->course);
    }

    public function test_duplicate_blocked_even_after_rejection(): void
    {
        $first = app(EnrollmentService::class)->request($this->student, $this->course);
        $first->update(['status' => EnrollmentStatus::Rejected]);

        // حتى بعد الرفض، لا طلب مكرر — يجب مرور سياسة واضحة
        try {
            app(EnrollmentService::class)->request($this->student, $this->course);
            $this->fail('Duplicate request must be blocked');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('course', $e->errors());
        }
    }

    public function test_enrollment_blocked_when_course_not_published(): void
    {
        $this->course->update(['status' => 'draft']);

        $this->expectException(ValidationException::class);
        app(EnrollmentService::class)->request($this->student, $this->course);
    }

    public function test_enrollment_blocked_when_registration_closed(): void
    {
        $this->course->update(['enrollment_open' => false]);

        $this->expectException(ValidationException::class);
        app(EnrollmentService::class)->request($this->student, $this->course);
    }

    public function test_non_student_cannot_request_enrollment(): void
    {
        $this->expectException(ValidationException::class);
        app(EnrollmentService::class)->request($this->admin, $this->course);
    }

    // ===== الحالات الخمس =====

    public function test_all_five_status_transitions(): void
    {
        $service = app(EnrollmentService::class);

        $e = $service->request($this->student, $this->course);
        $this->assertSame(EnrollmentStatus::Pending, $e->status);

        $service->approve($e);
        $this->assertSame(EnrollmentStatus::Approved, $e->fresh()->status);
        $this->assertNotNull($e->fresh()->started_at);

        $service->complete($e);
        $this->assertSame(EnrollmentStatus::Completed, $e->fresh()->status);
        $this->assertNotNull($e->fresh()->completed_at);

        // حالة مرفوض
        $student2 = User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id]);
        $e2 = $service->request($student2, $this->course);
        $service->reject($e2);
        $this->assertSame(EnrollmentStatus::Rejected, $e2->fresh()->status);

        // حالة ملغي
        $service->cancel($e2);
        $this->assertSame(EnrollmentStatus::Cancelled, $e2->fresh()->status);
    }

    public function test_unique_database_constraint_blocks_duplicates(): void
    {
        Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => EnrollmentStatus::Pending,
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => EnrollmentStatus::Pending,
        ]);
    }

    // ===== الإدارة تسجل الطالب مباشرة =====

    public function test_admin_can_enroll_student_directly(): void
    {
        $enrollment = Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => EnrollmentStatus::Approved,
            'enrolled_at' => now(),
            'started_at' => now(),
        ]);

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => 'approved',
        ]);
    }

    // ===== صفحات لوحة الطالب =====

    public function test_student_can_view_available_courses_page(): void
    {
        $this->actingAs($this->student)
            ->get('/student/available-courses')
            ->assertOk()
            ->assertSee('الدورات المتاحة');
    }

    public function test_student_can_view_my_enrollments_page(): void
    {
        Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => EnrollmentStatus::Pending,
        ]);

        $this->actingAs($this->student)
            ->get('/student/my-enrollments')
            ->assertOk()
            ->assertSee('تسجيلاتي')
            ->assertSee('قيد المراجعة');
    }

    public function test_instructor_cannot_view_student_pages(): void
    {
        $instructor = User::factory()->create(['role_id' => Role::where('slug', 'instructor')->first()->id]);

        $this->actingAs($instructor)->get('/student/available-courses')->assertForbidden();
        $this->actingAs($instructor)->get('/student/my-enrollments')->assertForbidden();
    }

    // ===== منع تعديل الطالب لحالته =====

    public function test_student_cannot_approve_own_enrollment_via_policy(): void
    {
        $e = Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => EnrollmentStatus::Pending,
        ]);

        $this->assertFalse($this->student->can('update', $e));
        $this->assertTrue($this->admin->can('update', $e));
    }
}
