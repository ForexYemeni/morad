<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\CourseModule;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use App\Services\ProgressService;
use Database\Seeders\CourseLevelSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $instructor;
    private User $student;
    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(CourseLevelSeeder::class);

        $this->admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->first()->id]);
        $this->instructor = User::factory()->create(['role_id' => Role::where('slug', 'instructor')->first()->id]);
        $this->student = User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id]);

        $specialty = Specialty::create(['name' => 'اختبار', 'slug' => 'p-'.uniqid()]);
        $this->course = Course::create([
            'title' => 'دورة اللوحات',
            'slug' => 'panel-'.uniqid(),
            'short_description' => 'وصف',
            'detailed_description' => 'تفصيل',
            'specialty_id' => $specialty->id,
            'level_id' => CourseLevel::first()->id,
            'instructor_id' => $this->instructor->id,
            'hours' => 8,
            'status' => 'published',
            'enrollment_open' => true,
        ]);

        $module = CourseModule::create(['course_id' => $this->course->id, 'title' => 'وحدة', 'position' => 1]);
        Lesson::create(['module_id' => $module->id, 'title' => 'درس 1', 'position' => 1, 'duration_minutes' => 10]);

        Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => EnrollmentStatus::Approved,
            'started_at' => now(),
        ]);
    }

    // ===== لوحة الطالب =====

    public function test_student_dashboard_loads(): void
    {
        $this->actingAs($this->student)
            ->get('/student')
            ->assertOk();
    }

    public function test_student_my_courses_page(): void
    {
        $this->actingAs($this->student)
            ->get('/student/my-courses')
            ->assertOk()
            ->assertSee('دورة اللوحات');
    }

    public function test_student_course_player_loads(): void
    {
        $this->actingAs($this->student)
            ->get('/student/course-player?courseId='.$this->course->id)
            ->assertOk()
            ->assertSee('دورة اللوحات')
            ->assertSee('نسبة الإنجاز');
    }

    public function test_course_player_blocks_unenrolled(): void
    {
        $outsider = User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id]);

        $this->actingAs($outsider)
            ->get('/student/course-player?courseId='.$this->course->id)
            ->assertForbidden();
    }

    public function test_instructor_cannot_access_student_player(): void
    {
        $this->actingAs($this->instructor)
            ->get('/student/course-player?courseId='.$this->course->id)
            ->assertForbidden();
    }

    // ===== لوحة المدرب =====

    public function test_instructor_dashboard_loads(): void
    {
        $this->actingAs($this->instructor)
            ->get('/instructor')
            ->assertOk();
    }

    public function test_instructor_my_courses_shows_only_own(): void
    {
        $otherInstructor = User::factory()->create(['role_id' => Role::where('slug', 'instructor')->first()->id]);
        $otherCourse = Course::create([
            'title' => 'دورة مدرب آخر XYZ',
            'slug' => 'other-'.uniqid(),
            'specialty_id' => $this->course->specialty_id,
            'level_id' => $this->course->level_id,
            'instructor_id' => $otherInstructor->id,
            'hours' => 5,
        ]);

        $response = $this->actingAs($this->instructor)->get('/instructor/my-courses');
        $response->assertOk();
        $response->assertSee('دورة اللوحات');
        $response->assertDontSee('دورة مدرب آخر XYZ');
    }

    public function test_instructor_my_students_shows_only_own_students(): void
    {
        $otherInstructor = User::factory()->create(['role_id' => Role::where('slug', 'instructor')->first()->id]);
        $otherCourse = Course::create([
            'title' => 'دورة أخرى',
            'slug' => 'oc-'.uniqid(),
            'specialty_id' => $this->course->specialty_id,
            'level_id' => $this->course->level_id,
            'instructor_id' => $otherInstructor->id,
            'hours' => 5,
        ]);

        $otherStudent = User::factory()->create([
            'role_id' => Role::where('slug', 'student')->first()->id,
            'name' => 'طالب آخر ABC',
        ]);
        Enrollment::create([
            'user_id' => $otherStudent->id,
            'course_id' => $otherCourse->id,
            'status' => EnrollmentStatus::Approved,
        ]);

        $response = $this->actingAs($this->instructor)->get('/instructor/my-students');
        $response->assertOk();
        $response->assertSee($this->student->name);
        $response->assertDontSee('طالب آخر ABC');
    }

    public function test_instructor_content_management_loads(): void
    {
        $this->actingAs($this->instructor)
            ->get('/instructor/course-content?courseId='.$this->course->id)
            ->assertOk()
            ->assertSee('الوحدات والدروس');
    }

    public function test_instructor_cannot_manage_others_content(): void
    {
        $otherInstructor = User::factory()->create(['role_id' => Role::where('slug', 'instructor')->first()->id]);
        $otherCourse = Course::create([
            'title' => 'دورة محمية',
            'slug' => 'protected-'.uniqid(),
            'specialty_id' => $this->course->specialty_id,
            'level_id' => $this->course->level_id,
            'instructor_id' => $otherInstructor->id,
            'hours' => 5,
        ]);

        $this->actingAs($this->instructor)
            ->get('/instructor/course-content?courseId='.$otherCourse->id)
            ->assertForbidden();
    }

    public function test_student_cannot_access_instructor_panel(): void
    {
        $this->actingAs($this->student)
            ->get('/instructor/my-courses')
            ->assertForbidden();

        $this->actingAs($this->student)
            ->get('/instructor/my-students')
            ->assertForbidden();
    }

    // ===== سجل نشاط الطالب =====

    public function test_student_activity_visible_through_progress(): void
    {
        $service = app(ProgressService::class);
        $service->recordView($this->student, Lesson::first());
        $service->markComplete($this->student, Lesson::first());

        $this->actingAs($this->student)
            ->get('/student/my-progress')
            ->assertOk()
            ->assertSee('دورة اللوحات');
    }
}
