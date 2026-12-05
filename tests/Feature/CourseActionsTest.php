<?php

namespace Tests\Feature;

use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use Database\Seeders\CourseLevelSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CourseActionsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $instructor;
    private Specialty $specialty;
    private CourseLevel $level;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(CourseLevelSeeder::class);

        $this->admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->first()->id]);
        $this->instructor = User::factory()->create(['role_id' => Role::where('slug', 'instructor')->first()->id]);
        $this->specialty = Specialty::create(['name' => 'برمجة', 'slug' => 'prog', 'status' => 'active']);
        $this->level = CourseLevel::first();
    }

    private function makeCompleteCourse(array $overrides = []): Course
    {
        return Course::create(array_merge([
            'title' => 'دورة متكاملة',
            'slug' => 'complete-'.uniqid(),
            'short_description' => 'وصف مختصر',
            'detailed_description' => 'وصف تفصيلي كامل',
            'specialty_id' => $this->specialty->id,
            'level_id' => $this->level->id,
            'instructor_id' => $this->instructor->id,
            'hours' => 20,
            'type' => 'free',
            'status' => CourseStatus::Draft,
        ], $overrides));
    }

    // ===== إنشاء وتعديل =====

    public function test_admin_can_create_course_via_form(): void
    {
        Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\Courses\Pages\CreateCourse::class)
            ->fillForm([
                'title' => 'دورة جديدة من النموذج',
                'specialty_id' => $this->specialty->id,
                'level_id' => $this->level->id,
                'instructor_id' => $this->instructor->id,
                'hours' => 15,
                'short_description' => 'وصف مختصر',
                'detailed_description' => 'وصف تفصيلي',
                'type' => 'free',
                'status' => 'draft',
                'enrollment_open' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('courses', ['title' => 'دورة جديدة من النموذج']);
    }

    public function test_admin_can_edit_course(): void
    {
        $course = $this->makeCompleteCourse();

        Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\Courses\Pages\EditCourse::class, ['record' => $course->getKey()])
            ->fillForm(['title' => 'عنوان معدل'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('عنوان معدل', $course->fresh()->title);
    }

    // ===== النشر =====

    public function test_complete_course_can_be_published(): void
    {
        $course = $this->makeCompleteCourse();

        Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\Courses\Pages\EditCourse::class, ['record' => $course->getKey()])
            ->callAction('publish');

        $course->refresh();
        $this->assertSame(CourseStatus::Published, $course->status);
        $this->assertNotNull($course->published_at);
    }

    public function test_incomplete_course_cannot_be_published_via_action(): void
    {
        // دورة بدون مدرب
        $course = $this->makeCompleteCourse(['instructor_id' => null, 'hours' => 0]);

        Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\Courses\Pages\EditCourse::class, ['record' => $course->getKey()])
            ->callAction('publish');

        $course->refresh();
        $this->assertSame(CourseStatus::Draft, $course->status, 'Course must stay draft if incomplete');
    }

    // ===== الأرشفة =====

    public function test_course_can_be_archived(): void
    {
        $course = $this->makeCompleteCourse(['status' => CourseStatus::Published]);

        Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\Courses\Pages\EditCourse::class, ['record' => $course->getKey()])
            ->callAction('archive');

        $course->refresh();
        $this->assertSame(CourseStatus::Archived, $course->status);
        $this->assertFalse($course->enrollment_open);
    }

    // ===== إيقاف/فتح التسجيل =====

    public function test_enrollment_can_be_toggled(): void
    {
        $course = $this->makeCompleteCourse(['enrollment_open' => true]);

        Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\Courses\Pages\EditCourse::class, ['record' => $course->getKey()])
            ->callAction('toggleEnrollment');

        $this->assertFalse($course->fresh()->enrollment_open);

        Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\Courses\Pages\EditCourse::class, ['record' => $course->getKey()])
            ->callAction('toggleEnrollment');

        $this->assertTrue($course->fresh()->enrollment_open);
    }

    // ===== المعاينة =====

    public function test_course_view_page_loads(): void
    {
        $course = $this->makeCompleteCourse();

        $this->actingAs($this->admin)
            ->get('/admin/courses/'.$course->getKey())
            ->assertOk()
            ->assertSee('دورة متكاملة');
    }

    // ===== حذف وفق الضوابط =====

    public function test_course_with_enrollments_cannot_be_deleted_by_instructor(): void
    {
        $course = $this->makeCompleteCourse();

        \App\Models\Enrollment::create([
            'user_id' => User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id])->id,
            'course_id' => $course->id,
            'status' => 'approved',
        ]);

        $this->assertFalse($this->instructor->can('delete', $course));
        $this->assertTrue($this->admin->can('delete', $course));
    }

    public function test_empty_course_can_be_deleted(): void
    {
        $course = $this->makeCompleteCourse();

        $this->assertTrue($this->instructor->can('delete', $course));
        $this->assertTrue($this->admin->can('delete', $course));
    }

    // ===== حماية المدرب لدوراته =====

    public function test_instructor_cannot_publish_others_course(): void
    {
        $otherInstructor = User::factory()->create(['role_id' => Role::where('slug', 'instructor')->first()->id]);
        $course = $this->makeCompleteCourse(['instructor_id' => $otherInstructor->id]);

        $this->assertFalse($this->instructor->can('publish', $course));
        $this->assertTrue($otherInstructor->can('publish', $course));
        $this->assertTrue($this->admin->can('publish', $course));
    }
}
