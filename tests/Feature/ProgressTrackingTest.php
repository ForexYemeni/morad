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

class ProgressTrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $instructor;
    private Course $course;
    private Lesson $lesson1;
    private Lesson $lesson2;
    private Lesson $lesson3;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(CourseLevelSeeder::class);

        $this->student = User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id]);
        $this->instructor = User::factory()->create(['role_id' => Role::where('slug', 'instructor')->first()->id]);

        $specialty = Specialty::create(['name' => 'اختبار', 'slug' => 'p-'.uniqid()]);
        $this->course = Course::create([
            'title' => 'دورة التقدم',
            'slug' => 'progress-'.uniqid(),
            'short_description' => 'وصف',
            'detailed_description' => 'تفصيل',
            'specialty_id' => $specialty->id,
            'level_id' => CourseLevel::first()->id,
            'instructor_id' => $this->instructor->id,
            'hours' => 5,
            'status' => 'published',
        ]);

        $module = CourseModule::create(['course_id' => $this->course->id, 'title' => 'وحدة', 'position' => 1]);
        $this->lesson1 = Lesson::create(['module_id' => $module->id, 'title' => 'درس 1', 'position' => 1, 'duration_minutes' => 10]);
        $this->lesson2 = Lesson::create(['module_id' => $module->id, 'title' => 'درس 2', 'position' => 2, 'duration_minutes' => 20]);
        $this->lesson3 = Lesson::create(['module_id' => $module->id, 'title' => 'درس 3', 'position' => 3, 'duration_minutes' => 15]);

        Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => EnrollmentStatus::Approved,
            'started_at' => now(),
        ]);
    }

    // ===== الحساب التلقائي =====

    public function test_percentage_starts_at_zero(): void
    {
        $percent = app(ProgressService::class)->percentFor($this->student, $this->course);
        $this->assertSame(0, $percent);
    }

    public function test_percentage_calculates_correctly(): void
    {
        $service = app(ProgressService::class);

        $service->markComplete($this->student, $this->lesson1);
        $this->assertSame(33, $service->percentFor($this->student, $this->course));

        $service->markComplete($this->student, $this->lesson2);
        $this->assertSame(67, $service->percentFor($this->student, $this->course));

        $service->markComplete($this->student, $this->lesson3);
        $this->assertSame(100, $service->percentFor($this->student, $this->course));
    }

    public function test_completing_all_lessons_completes_enrollment(): void
    {
        $service = app(ProgressService::class);
        $service->markComplete($this->student, $this->lesson1);
        $service->markComplete($this->student, $this->lesson2);
        $service->markComplete($this->student, $this->lesson3);

        $enrollment = Enrollment::where('user_id', $this->student->id)
            ->where('course_id', $this->course->id)
            ->first();

        $this->assertSame(EnrollmentStatus::Completed, $enrollment->status);
        $this->assertNotNull($enrollment->completed_at);
    }

    // ===== لا تعديل يدوي =====

    public function test_progress_cannot_be_updated_manually_via_endpoint(): void
    {
        // السياسة تمنع التحديث من أي مستخدم — لا تعديل يدوي للنسبة إطلاقاً
        $progress = \App\Models\LessonProgress::create([
            'user_id' => $this->student->id,
            'lesson_id' => $this->lesson1->id,
            'is_completed' => false,
        ]);

        $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->first()->id]);

        $this->assertFalse($this->student->can('update', $progress));
        $this->assertFalse($admin->can('update', $progress));
        $this->assertFalse($this->instructor->can('update', $progress));
        $this->assertFalse($this->student->can('delete', $progress));
    }

    public function test_direct_progress_tampering_is_blocked_by_policy(): void
    {
        $progress = \App\Models\LessonProgress::create([
            'user_id' => $this->student->id,
            'lesson_id' => $this->lesson1->id,
        ]);

        // محاولة عبر النموذج مرفوضة بالسياسة
        $this->assertFalse($this->student->can('update', $progress));
    }

    // ===== الوصول =====

    public function test_unenrolled_student_cannot_track_restricted_lesson(): void
    {
        $other = User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id]);

        $this->actingAs($other)
            ->post("/lessons/{$this->lesson1->id}/complete")
            ->assertForbidden();
    }

    public function test_enrolled_student_can_track_lessons(): void
    {
        $this->actingAs($this->student)
            ->post("/lessons/{$this->lesson1->id}/complete")
            ->assertOk()
            ->assertJson(['is_completed' => true]);

        $this->assertDatabaseHas('lesson_progress', [
            'user_id' => $this->student->id,
            'lesson_id' => $this->lesson1->id,
            'is_completed' => true,
        ]);
    }

    public function test_view_recording_updates_last_activity(): void
    {
        $this->actingAs($this->student)
            ->post("/lessons/{$this->lesson2->id}/view")
            ->assertRedirect();

        $this->assertDatabaseHas('lesson_progress', [
            'user_id' => $this->student->id,
            'lesson_id' => $this->lesson2->id,
        ]);

        $progress = \App\Models\LessonProgress::where('user_id', $this->student->id)
            ->where('lesson_id', $this->lesson2->id)
            ->first();

        $this->assertNotNull($progress->last_viewed_at);
        $this->assertFalse($progress->is_completed);
    }

    public function test_watch_time_accumulates(): void
    {
        $this->actingAs($this->student)
            ->postJson("/lessons/{$this->lesson1->id}/watch-time", ['seconds' => 300])
            ->assertOk();

        $this->actingAs($this->student)
            ->postJson("/lessons/{$this->lesson1->id}/watch-time", ['seconds' => 200])
            ->assertOk();

        $progress = \App\Models\LessonProgress::where('user_id', $this->student->id)
            ->where('lesson_id', $this->lesson1->id)
            ->first();

        $this->assertSame(500, $progress->watched_seconds);
    }

    public function test_invalid_watch_time_rejected(): void
    {
        $this->actingAs($this->student)
            ->postJson("/lessons/{$this->lesson1->id}/watch-time", ['seconds' => 99999])
            ->assertStatus(422);
    }

    public function test_free_lesson_trackable_without_enrollment(): void
    {
        $freeLesson = Lesson::create([
            'module_id' => $this->lesson1->module_id,
            'title' => 'درس مجاني',
            'is_free' => true,
        ]);

        $other = User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id]);

        $this->actingAs($other)
            ->post("/lessons/{$freeLesson->id}/complete")
            ->assertOk();
    }

    public function test_unmark_complete_works(): void
    {
        app(ProgressService::class)->markComplete($this->student, $this->lesson1);

        $this->actingAs($this->student)
            ->post("/lessons/{$this->lesson1->id}/incomplete")
            ->assertOk()
            ->assertJson(['is_completed' => false]);

        $this->assertDatabaseHas('lesson_progress', [
            'user_id' => $this->student->id,
            'lesson_id' => $this->lesson1->id,
            'is_completed' => false,
        ]);
    }

    // ===== صفحة تقدمي =====

    public function test_my_progress_page_loads(): void
    {
        app(ProgressService::class)->markComplete($this->student, $this->lesson1);

        $this->actingAs($this->student)
            ->get('/student/my-progress')
            ->assertOk()
            ->assertSee('تقدمي')
            ->assertSee('دورة التقدم');
    }

    public function test_last_viewed_lesson_is_reported(): void
    {
        $service = app(ProgressService::class);
        $service->recordView($this->student, $this->lesson2);

        $last = $service->lastViewedLesson($this->student, $this->course);
        $this->assertNotNull($last);
        $this->assertSame('درس 2', $last->title);
    }

    public function test_total_minutes_reported(): void
    {
        $service = app(ProgressService::class);
        $service->addWatchTime($this->student, $this->lesson1, 600); // 10 دقائق

        $this->assertSame(10, $service->totalMinutes($this->student, $this->course));
    }
}
