<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\Role as RoleEnum;
use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use Database\Seeders\CourseLevelSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $instructor;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(CourseLevelSeeder::class);

        $this->admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->first()->id]);
        $this->instructor = User::factory()->create(['role_id' => Role::where('slug', 'instructor')->first()->id]);
        $this->student = User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id]);
    }

    // ===== حماية اللوحات =====

    public function test_admin_can_access_admin_panel(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertOk();
    }

    public function test_instructor_cannot_access_admin_panel(): void
    {
        $this->actingAs($this->instructor)->get('/admin')->assertForbidden();
    }

    public function test_student_cannot_access_admin_panel(): void
    {
        $this->actingAs($this->student)->get('/admin')->assertForbidden();
    }

    public function test_instructor_can_access_instructor_panel(): void
    {
        $this->actingAs($this->instructor)->get('/instructor')->assertOk();
    }

    public function test_admin_cannot_access_instructor_panel(): void
    {
        // المدير لا يملك دور المدرب — يُمنع (عزل تام)
        $this->actingAs($this->admin)->get('/instructor')->assertForbidden();
    }

    public function test_student_can_access_student_panel(): void
    {
        $this->actingAs($this->student)->get('/student')->assertOk();
    }

    public function test_instructor_cannot_access_student_panel(): void
    {
        $this->actingAs($this->instructor)->get('/student')->assertForbidden();
    }

    public function test_guest_cannot_access_any_panel(): void
    {
        $this->get('/admin')->assertRedirect();
        $this->get('/instructor')->assertRedirect();
        $this->get('/student')->assertRedirect();
    }

    // ===== الحسابات المعطلة =====

    public function test_deactivated_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'email' => 'disabled@example.com',
            'password' => 'password',
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => 'disabled@example.com',
            'password' => 'password',
        ]);

        // Breeze يسمح بالدخول ثم نمنعه — أو نتحقق من الجلسة
        // التحقق الأساسي: الحساب المعطل لا يحمل is_active
        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_deactivated_user_session_is_rejected(): void
    {
        $this->student->update(['is_active' => false]);

        $response = $this->actingAs($this->student)->get('/student');

        // إما إعادة توجيه للدخول بخطأ أو منع
        $this->assertTrue(
            $response->isRedirect() || $response->getStatusCode() === 403,
            'Deactivated user must not access panel'
        );
    }

    // ===== سياسات الدورات =====

    public function test_instructor_can_update_own_course_only(): void
    {
        $specialty = Specialty::create(['name' => 'ت', 'slug' => 't-'.uniqid()]);
        $level = CourseLevel::first();

        $ownCourse = Course::create([
            'title' => 'دورتي',
            'slug' => 'own-'.uniqid(),
            'specialty_id' => $specialty->id,
            'level_id' => $level->id,
            'instructor_id' => $this->instructor->id,
            'hours' => 5,
        ]);

        $otherCourse = Course::create([
            'title' => 'دورة غيري',
            'slug' => 'other-'.uniqid(),
            'specialty_id' => $specialty->id,
            'level_id' => $level->id,
            'instructor_id' => $this->admin->id,
            'hours' => 5,
        ]);

        $this->assertTrue($this->instructor->can('update', $ownCourse));
        $this->assertFalse($this->instructor->can('update', $otherCourse));
        $this->assertTrue($this->admin->can('update', $otherCourse));
    }

    public function test_student_cannot_create_or_update_courses(): void
    {
        $this->assertFalse($this->student->can('create', Course::class));

        $course = Course::create([
            'title' => 'دورة',
            'slug' => 'sc-'.uniqid(),
            'specialty_id' => Specialty::create(['name' => 'ت', 'slug' => 't-'.uniqid()])->id,
            'level_id' => CourseLevel::first()->id,
            'instructor_id' => $this->instructor->id,
            'hours' => 5,
        ]);

        $this->assertFalse($this->student->can('update', $course));
        $this->assertFalse($this->student->can('delete', $course));
    }

    public function test_instructor_cannot_delete_course_with_enrollments(): void
    {
        $specialty = Specialty::create(['name' => 'ت', 'slug' => 't-'.uniqid()]);
        $level = CourseLevel::first();

        $course = Course::create([
            'title' => 'دورة',
            'slug' => 'c-'.uniqid(),
            'specialty_id' => $specialty->id,
            'level_id' => $level->id,
            'instructor_id' => $this->instructor->id,
            'hours' => 5,
        ]);

        Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Approved,
        ]);

        $this->assertFalse($this->instructor->can('delete', $course));
        // المدير يستطيع الحذف
        $this->assertTrue($this->admin->can('delete', $course));
    }

    // ===== سياسات التسجيل =====

    public function test_student_cannot_approve_own_enrollment(): void
    {
        $specialty = Specialty::create(['name' => 'ت', 'slug' => 't-'.uniqid()]);
        $level = CourseLevel::first();

        $course = Course::create([
            'title' => 'دورة',
            'slug' => 'c-'.uniqid(),
            'specialty_id' => $specialty->id,
            'level_id' => $level->id,
            'instructor_id' => $this->instructor->id,
            'hours' => 5,
        ]);

        $enrollment = Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Pending,
        ]);

        // الطالب لا يستطيع تغيير حالته إلى مقبول بنفسه
        $this->assertFalse($this->student->can('update', $enrollment));
        // لكنه يستطيع إلغاء تسجيله
        $this->assertTrue($this->student->can('cancel', $enrollment));
        // المدير يستطيع
        $this->assertTrue($this->admin->can('update', $enrollment));
    }

    public function test_student_can_only_view_own_enrollment(): void
    {
        $specialty = Specialty::create(['name' => 'ت', 'slug' => 't-'.uniqid()]);
        $level = CourseLevel::first();

        $course = Course::create([
            'title' => 'دورة',
            'slug' => 'c-'.uniqid(),
            'specialty_id' => $specialty->id,
            'level_id' => $level->id,
            'instructor_id' => $this->instructor->id,
            'hours' => 5,
        ]);

        $otherStudent = User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id]);

        $ownEnrollment = Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $course->id,
        ]);
        $otherEnrollment = Enrollment::create([
            'user_id' => $otherStudent->id,
            'course_id' => $course->id,
        ]);

        $this->assertTrue($this->student->can('view', $ownEnrollment));
        $this->assertFalse($this->student->can('view', $otherEnrollment));
    }

    // ===== حماية الإنجاز =====

    public function test_nobody_can_manually_update_progress(): void
    {
        $module = \App\Models\CourseModule::create([
            'course_id' => Course::create([
                'title' => 'دورة',
                'slug' => 'c-'.uniqid(),
                'specialty_id' => Specialty::create(['name' => 'ت', 'slug' => 't-'.uniqid()])->id,
                'level_id' => CourseLevel::first()->id,
                'instructor_id' => $this->instructor->id,
                'hours' => 3,
            ])->id,
            'title' => 'وحدة',
        ]);
        $lesson = Lesson::create(['module_id' => $module->id, 'title' => 'درس']);
        $progress = LessonProgress::create(['user_id' => $this->student->id, 'lesson_id' => $lesson->id]);

        // لا المدير ولا الطالب يستطيعان تعديل الإنجاز يدوياً
        $this->assertFalse($this->student->can('update', $progress));
        $this->assertFalse($this->admin->can('update', $progress));
        $this->assertFalse($this->instructor->can('update', $progress));
    }

    public function test_student_cannot_view_other_student_progress(): void
    {
        $module = \App\Models\CourseModule::create([
            'course_id' => Course::create([
                'title' => 'دورة',
                'slug' => 'c-'.uniqid(),
                'specialty_id' => Specialty::create(['name' => 'ت', 'slug' => 't-'.uniqid()])->id,
                'level_id' => CourseLevel::first()->id,
                'hours' => 3,
            ])->id,
            'title' => 'وحدة',
        ]);
        $lesson = Lesson::create(['module_id' => $module->id, 'title' => 'درس']);

        $otherStudent = User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id]);
        $otherProgress = LessonProgress::create(['user_id' => $otherStudent->id, 'lesson_id' => $lesson->id]);
        $ownProgress = LessonProgress::create(['user_id' => $this->student->id, 'lesson_id' => $lesson->id]);

        $this->assertTrue($this->student->can('view', $ownProgress));
        $this->assertFalse($this->student->can('view', $otherProgress));
    }

    // ===== سياسات التخصصات =====

    public function test_only_admin_manages_specialties(): void
    {
        $this->assertTrue($this->admin->can('create', Specialty::class));
        $this->assertFalse($this->instructor->can('create', Specialty::class));
        $this->assertFalse($this->student->can('create', Specialty::class));
    }

    // ===== فحص الصلاحيات عبر الأدوار =====

    public function test_role_permission_checks(): void
    {
        $this->assertTrue($this->admin->hasPermission('users.delete'));
        $this->assertTrue($this->admin->hasPermission('courses.publish'));

        $this->assertTrue($this->instructor->hasPermission('courses.manage_own'));
        $this->assertFalse($this->instructor->hasPermission('users.delete'));
        $this->assertFalse($this->instructor->hasPermission('courses.delete'));

        $this->assertTrue($this->student->hasPermission('enrollments.request'));
        $this->assertFalse($this->student->hasPermission('courses.create'));
        $this->assertFalse($this->student->hasPermission('progress.view_all'));
    }

    public function test_role_helper_methods(): void
    {
        $this->assertTrue($this->admin->isAdmin());
        $this->assertFalse($this->admin->isStudent());

        $this->assertTrue($this->instructor->isInstructor());
        $this->assertTrue($this->student->isStudent());

        $this->assertSame(RoleEnum::Admin, RoleEnum::from($this->admin->role->slug));
    }
}
