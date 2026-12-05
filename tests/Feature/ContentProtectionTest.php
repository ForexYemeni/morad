<?php

namespace Tests\Feature;

use App\Http\Controllers\VideoStreamController;
use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\CourseModule;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use Database\Seeders\CourseLevelSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ContentProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected User $student;

    protected User $outsider;

    protected Course $course;

    protected Lesson $paidLesson;

    protected Lesson $freeLesson;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(CourseLevelSeeder::class);

        $this->student = User::factory()->create([
            'role_id' => Role::where('slug', 'student')->first()->id,
        ]);

        $this->outsider = User::factory()->create([
            'role_id' => Role::where('slug', 'student')->first()->id,
        ]);

        $instructor = User::factory()->create([
            'role_id' => Role::where('slug', 'instructor')->first()->id,
        ]);

        $specialty = Specialty::create(['name' => 'تمريض', 'slug' => 'cp-' . uniqid()]);
        $this->course = Course::create([
            'title' => 'دورة محمية',
            'slug' => 'cp-' . uniqid(),
            'short_description' => 'و',
            'detailed_description' => 'ت',
            'specialty_id' => $specialty->id,
            'level_id' => CourseLevel::first()->id,
            'instructor_id' => $instructor->id,
            'hours' => 5,
            'status' => 'published',
        ]);

        $module = CourseModule::create([
            'course_id' => $this->course->id,
            'title' => 'وحدة',
            'position' => 1,
        ]);

        $this->paidLesson = Lesson::create([
            'module_id' => $module->id,
            'title' => 'درس مدفوع',
            'content' => 'محتوى المدفوع',
            'is_free' => false,
            'video_url' => '/videos/secret-lesson.mp4',
            'duration_minutes' => 10,
            'position' => 1,
        ]);

        $this->freeLesson = Lesson::create([
            'module_id' => $module->id,
            'title' => 'درس مجاني',
            'content' => 'محتوى مجاني',
            'is_free' => true,
            'video_url' => '/videos/free-lesson.mp4',
            'duration_minutes' => 5,
            'position' => 2,
        ]);

        // تسجيل الطالب الأول
        Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => 'approved',
        ]);

        // ملف فيديو تجريبي بروابط MP4 حقيقية حتى يتعرف عليه mime
        $mp4Header = "\x00\x00\x00\x20ftypmp42" . str_repeat("\x00", 16);
        Storage::disk('local')->put('videos/secret-lesson.mp4', $mp4Header . str_repeat('FAKEVIDEO', 500));
        Storage::disk('local')->put('videos/free-lesson.mp4', $mp4Header . str_repeat('FREEVIDEO', 500));
    }

    // ===== التوقيع والصلاحيات =====

    public function test_signed_url_is_generated_for_lesson(): void
    {
        $url = app(VideoStreamController::class)->signedUrl($this->paidLesson);

        $this->assertStringContainsString('/lessons/' . $this->paidLesson->id . '/video', $url);
        $this->assertStringContainsString('signature=', $url);
        $this->assertStringContainsString('expires=', $url); // يُضاف تلقائياً
    }

    public function test_video_requires_valid_signature(): void
    {
        $this->actingAs($this->student);

        // بدون توقيع
        $this->get("/lessons/{$this->paidLesson->id}/video")->assertForbidden();

        // توقيع مزوّر
        $this->get("/lessons/{$this->paidLesson->id}/video?expires=9999999999&signature=bad")
            ->assertForbidden();
    }

    public function test_enrolled_student_can_stream_paid_lesson(): void
    {
        $url = app(VideoStreamController::class)->signedUrl($this->paidLesson);

        $response = $this->actingAs($this->student)->get($url);
        $response->assertOk();
        $this->assertStringContainsString('video', $response->headers->get('content-type'));
        $this->assertStringContainsString('no-store', $response->headers->get('cache-control'));
    }

    public function test_unenrolled_student_cannot_stream_paid_lesson(): void
    {
        $url = app(VideoStreamController::class)->signedUrl($this->paidLesson);

        $this->actingAs($this->outsider)->get($url)->assertForbidden();
    }

    public function test_guest_cannot_stream_paid_lesson(): void
    {
        $url = app(VideoStreamController::class)->signedUrl($this->paidLesson);

        $this->get($url)->assertRedirect(); // signed middleware + auth
    }

    public function test_free_lesson_streamable_by_any_logged_student(): void
    {
        $url = app(VideoStreamController::class)->signedUrl($this->freeLesson);

        $this->actingAs($this->outsider)->get($url)->assertOk();
    }

    public function test_instructor_owner_can_stream_without_enrollment(): void
    {
        $instructor = User::find($this->course->instructor_id);
        $url = app(VideoStreamController::class)->signedUrl($this->paidLesson);

        $this->actingAs($instructor)->get($url)->assertOk();
    }

    public function test_admin_can_stream_any_lesson(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::where('slug', 'admin')->first()->id,
        ]);
        $url = app(VideoStreamController::class)->signedUrl($this->paidLesson);

        $this->actingAs($admin)->get($url)->assertOk();
    }

    // ===== دعم Range (التنقل داخل الفيديو) =====

    public function test_range_request_returns_partial_content(): void
    {
        $url = app(VideoStreamController::class)->signedUrl($this->paidLesson);

        $response = $this->actingAs($this->student)
            ->call('GET', $url, [], [], [], ['HTTP_RANGE' => 'bytes=0-99']);

        $response->assertStatus(206);
        $this->assertSame('100', $response->headers->get('content-length'));
        $this->assertStringContainsString('bytes 0-99/', $response->headers->get('content-range'));
    }

    public function test_invalid_range_returns_416(): void
    {
        $url = app(VideoStreamController::class)->signedUrl($this->paidLesson);

        $response = $this->actingAs($this->student)
            ->call('GET', $url, [], [], [], ['HTTP_RANGE' => 'bytes=99999999-99999999']);

        $response->assertStatus(416);
    }

    // ===== حماية التخزين =====

    public function test_private_storage_files_not_web_accessible(): void
    {
        // الملف في التخزين الخاص (private disk) — لا يُخدَّم كملف ثابت عام
        $this->get('/videos/secret-lesson.mp4')->assertNotFound();

        $response = $this->get('/storage/videos/secret-lesson.mp4');
        $this->assertContains($response->getStatusCode(), [403, 404], 'الملف الخاص يجب ألا يُخدَّم علناً');
        $this->assertStringNotContainsString('FAKEVIDEO', $response->getContent());
    }

    public function test_video_404_when_file_missing(): void
    {
        Storage::disk('local')->delete('videos/secret-lesson.mp4');

        $url = app(VideoStreamController::class)->signedUrl($this->paidLesson);
        $this->actingAs($this->student)->get($url)->assertNotFound();
    }

    public function test_lesson_without_video_returns_404(): void
    {
        $this->paidLesson->update(['video_url' => null]);

        $url = app(VideoStreamController::class)->signedUrl($this->paidLesson);
        $this->actingAs($this->student)->get($url)->assertNotFound();
    }

    public function test_external_video_redirects_after_auth(): void
    {
        $this->paidLesson->update(['video_url' => 'https://youtube.com/watch?v=test']);

        $url = app(VideoStreamController::class)->signedUrl($this->paidLesson);
        $response = $this->actingAs($this->student)->get($url);

        $response->assertRedirect('https://youtube.com/watch?v=test');
    }

    public function test_external_video_blocked_for_unenrolled(): void
    {
        $this->paidLesson->update(['video_url' => 'https://youtube.com/watch?v=secret']);

        $url = app(VideoStreamController::class)->signedUrl($this->paidLesson);
        $this->actingAs($this->outsider)->get($url)->assertForbidden();
    }

    // ===== توقيع الروابط المؤقتة =====

    public function test_signed_url_expires(): void
    {
        $url = URL::temporarySignedRoute('lessons.video', now()->addHour(), [
            'lesson' => $this->paidLesson->id,
        ]);

        // رابط صالح
        $this->actingAs($this->student)->get($url)->assertOk();

        // رابط منتهي الصلاحية
        $oldUrl = URL::temporarySignedRoute('lessons.video', now()->subMinute(), [
            'lesson' => $this->paidLesson->id,
        ]);

        $this->actingAs($this->student)->get($oldUrl)->assertForbidden();
    }

    // ===== روابط المرفقات =====

    public function test_attachment_download_requires_access(): void
    {
        // المرفقات محمية بالفعل — نتحقق أن غير المسجل ممنوع
        $this->actingAs($this->outsider);

        $attachment = new \App\Models\LessonAttachment([
            'lesson_id' => $this->paidLesson->id,
            'original_name' => 'secret.pdf',
            'path' => 'attachments/secret.pdf',
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'size' => 100,
        ]);
        $attachment->save();

        $this->get("/attachments/{$attachment->id}")->assertForbidden();
    }
}
