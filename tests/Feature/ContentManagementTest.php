<?php

namespace Tests\Feature;

use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use Database\Seeders\CourseLevelSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ContentManagementTest extends TestCase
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

        $specialty = Specialty::create(['name' => 'اختبار', 'slug' => 'test-'.uniqid()]);
        $this->course = Course::create([
            'title' => 'دورة المحتوى',
            'slug' => 'content-'.uniqid(),
            'short_description' => 'وصف',
            'detailed_description' => 'تفصيل',
            'specialty_id' => $specialty->id,
            'level_id' => CourseLevel::first()->id,
            'instructor_id' => $this->instructor->id,
            'hours' => 10,
            'status' => CourseStatus::Published,
        ]);
    }

    // ===== الوحدات =====

    public function test_admin_can_create_module(): void
    {
        Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\CourseModules\Pages\CreateCourseModule::class)
            ->fillForm([
                'course_id' => $this->course->id,
                'title' => 'الوحدة الأولى',
                'position' => 1,
                'description' => 'وصف الوحدة',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('course_modules', ['title' => 'الوحدة الأولى', 'course_id' => $this->course->id]);
    }

    public function test_module_ordering_is_preserved(): void
    {
        $m1 = CourseModule::create(['course_id' => $this->course->id, 'title' => 'أ', 'position' => 1]);
        $m2 = CourseModule::create(['course_id' => $this->course->id, 'title' => 'ب', 'position' => 2]);
        $m3 = CourseModule::create(['course_id' => $this->course->id, 'title' => 'ج', 'position' => 3]);

        // تغيير الترتيب
        $m3->update(['position' => 1]);
        $m1->update(['position' => 3]);

        $order = $this->course->modules()->pluck('title')->toArray();
        // m3 → position 1, m2 → position 2 (بقي), m1 → position 3
        $this->assertSame(['ج', 'ب', 'أ'], $order);
    }

    // ===== الدروس =====

    public function test_admin_can_create_lesson(): void
    {
        $module = CourseModule::create(['course_id' => $this->course->id, 'title' => 'وحدة', 'position' => 1]);

        Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\Lessons\Pages\CreateLesson::class)
            ->fillForm([
                'module_id' => $module->id,
                'title' => 'الدرس الأول',
                'position' => 1,
                'duration_minutes' => 30,
                'content' => 'محتوى الدرس',
                'video_url' => 'https://youtube.com/watch?v=test',
                'is_free' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('lessons', ['title' => 'الدرس الأول', 'duration_minutes' => 30]);
    }

    public function test_lesson_ordering_within_module(): void
    {
        $module = CourseModule::create(['course_id' => $this->course->id, 'title' => 'وحدة', 'position' => 1]);
        Lesson::create(['module_id' => $module->id, 'title' => 'درس 1', 'position' => 1]);
        Lesson::create(['module_id' => $module->id, 'title' => 'درس 2', 'position' => 2]);
        Lesson::create(['module_id' => $module->id, 'title' => 'درس 3', 'position' => 3]);

        $titles = $module->lessons()->pluck('title')->toArray();
        $this->assertSame(['درس 1', 'درس 2', 'درس 3'], $titles);
    }

    // ===== حماية الملفات =====

    public function test_unauthenticated_user_cannot_download_attachment(): void
    {
        $module = CourseModule::create(['course_id' => $this->course->id, 'title' => 'وحدة']);
        $lesson = Lesson::create(['module_id' => $module->id, 'title' => 'درس']);
        $attachment = LessonAttachment::create([
            'lesson_id' => $lesson->id,
            'disk' => 'local',
            'path' => 'lessons/1/test.pdf',
            'original_name' => 'test.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1000,
        ]);

        $this->get("/attachments/{$attachment->id}")->assertRedirect();
    }

    public function test_non_enrolled_student_cannot_download_restricted_attachment(): void
    {
        $module = CourseModule::create(['course_id' => $this->course->id, 'title' => 'وحدة']);
        $lesson = Lesson::create(['module_id' => $module->id, 'title' => 'درس', 'is_free' => false]);
        $attachment = LessonAttachment::create([
            'lesson_id' => $lesson->id,
            'disk' => 'local',
            'path' => 'lessons/1/restricted.pdf',
            'original_name' => 'restricted.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1000,
        ]);

        $this->actingAs($this->student)
            ->get("/attachments/{$attachment->id}")
            ->assertForbidden();
    }

    public function test_enrolled_student_can_download_restricted_attachment(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('lessons/1/allowed.pdf', 'PDF CONTENT');

        $module = CourseModule::create(['course_id' => $this->course->id, 'title' => 'وحدة']);
        $lesson = Lesson::create(['module_id' => $module->id, 'title' => 'درس', 'is_free' => false]);
        $attachment = LessonAttachment::create([
            'lesson_id' => $lesson->id,
            'disk' => 'local',
            'path' => 'lessons/1/allowed.pdf',
            'original_name' => 'allowed.pdf',
            'mime_type' => 'application/pdf',
            'size' => 11,
        ]);

        \App\Models\Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => 'approved',
        ]);

        $this->actingAs($this->student)
            ->get("/attachments/{$attachment->id}")
            ->assertOk();
    }

    public function test_anyone_can_download_free_lesson_attachment(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('lessons/1/free.pdf', 'FREE PDF');

        $module = CourseModule::create(['course_id' => $this->course->id, 'title' => 'وحدة']);
        $lesson = Lesson::create(['module_id' => $module->id, 'title' => 'درس مجاني', 'is_free' => true]);
        $attachment = LessonAttachment::create([
            'lesson_id' => $lesson->id,
            'disk' => 'local',
            'path' => 'lessons/1/free.pdf',
            'original_name' => 'free.pdf',
            'mime_type' => 'application/pdf',
            'size' => 8,
        ]);

        $this->actingAs($this->student)
            ->get("/attachments/{$attachment->id}")
            ->assertOk();
    }

    public function test_instructor_can_download_own_course_attachment(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('lessons/1/own.pdf', 'OWN');

        $module = CourseModule::create(['course_id' => $this->course->id, 'title' => 'وحدة']);
        $lesson = Lesson::create(['module_id' => $module->id, 'title' => 'درس']);
        $attachment = LessonAttachment::create([
            'lesson_id' => $lesson->id,
            'disk' => 'local',
            'path' => 'lessons/1/own.pdf',
            'original_name' => 'own.pdf',
            'mime_type' => 'application/pdf',
            'size' => 3,
        ]);

        $this->actingAs($this->instructor)
            ->get("/attachments/{$attachment->id}")
            ->assertOk();
    }

    // ===== رفع الملفات =====

    public function test_instructor_can_upload_attachment(): void
    {
        Storage::fake('local');

        $module = CourseModule::create(['course_id' => $this->course->id, 'title' => 'وحدة']);
        $lesson = Lesson::create(['module_id' => $module->id, 'title' => 'درس']);

        $file = UploadedFile::fake()->create('materials.pdf', 500, 'application/pdf');

        $this->actingAs($this->instructor)
            ->post("/lessons/{$lesson->id}/attachments", ['file' => $file])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('lesson_attachments', ['lesson_id' => $lesson->id, 'original_name' => 'materials.pdf']);
    }

    public function test_student_cannot_upload_attachment(): void
    {
        Storage::fake('local');

        $module = CourseModule::create(['course_id' => $this->course->id, 'title' => 'وحدة']);
        $lesson = Lesson::create(['module_id' => $module->id, 'title' => 'درس']);

        $file = UploadedFile::fake()->create('evil.pdf', 100, 'application/pdf');

        $this->actingAs($this->student)
            ->post("/lessons/{$lesson->id}/attachments", ['file' => $file])
            ->assertForbidden();
    }

    public function test_dangerous_file_extension_is_rejected(): void
    {
        Storage::fake('local');

        $module = CourseModule::create(['course_id' => $this->course->id, 'title' => 'وحدة']);
        $lesson = Lesson::create(['module_id' => $module->id, 'title' => 'درس']);

        // محاولة رفع PHP file
        $file = UploadedFile::fake()->create('shell.php', 100, 'application/x-php');

        $response = $this->actingAs($this->instructor)
            ->post("/lessons/{$lesson->id}/attachments", ['file' => $file]);

        // إما رفض بالتحقق أو بامتداد غير مسموح
        $this->assertDatabaseMissing('lesson_attachments', ['original_name' => 'shell.php']);
    }

    public function test_oversized_file_is_rejected(): void
    {
        Storage::fake('local');

        $module = CourseModule::create(['course_id' => $this->course->id, 'title' => 'وحدة']);
        $lesson = Lesson::create(['module_id' => $module->id, 'title' => 'درس']);

        $file = UploadedFile::fake()->create('huge.pdf', 102401, 'application/pdf'); // > 100MB

        $this->actingAs($this->instructor)
            ->post("/lessons/{$lesson->id}/attachments", ['file' => $file])
            ->assertSessionHasErrors('file');
    }
}
