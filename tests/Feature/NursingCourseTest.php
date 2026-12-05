<?php

namespace Tests\Feature;

use App\Filament\Student\Pages\CoursePlayer;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CourseLevelSeeder;
use Database\Seeders\NursingCourseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NursingCourseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(CourseLevelSeeder::class);
        $this->seed(NursingCourseSeeder::class);
    }

    private function course(): Course
    {
        return Course::where('slug', 'nursing-fundamentals')->firstOrFail();
    }

    private function makeStudent(): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id]);
    }

    public function test_nursing_specialty_exists(): void
    {
        $this->assertDatabaseHas('specialties', ['slug' => 'nursing', 'name' => 'التمريض']);
    }

    public function test_nursing_course_is_published_with_price(): void
    {
        $course = $this->course();

        $this->assertSame('أساسيات التمريض', $course->title);
        $this->assertSame('published', $course->status->value);
        $this->assertSame('paid', $course->type->value);
        $this->assertGreaterThan(0, (float) $course->price);
        $this->assertNotNull($course->instructor_id);
        $this->assertNotNull($course->specialty_id);
    }

    public function test_half_lessons_free_half_paid(): void
    {
        $course = $this->course();
        $lessons = Lesson::whereIn('module_id', $course->modules()->pluck('id'))->get();

        $this->assertGreaterThanOrEqual(8, $lessons->count(), 'الدورة يجب أن تحتوي على دروس كافية');
        $free = $lessons->where('is_free', true)->count();
        $paid = $lessons->where('is_free', false)->count();

        $this->assertSame($free, $paid, "الدروس المجانية ({$free}) يجب أن تساوي المدفوعة ({$paid})");
        $this->assertGreaterThan(0, $free);
    }

    public function test_all_lessons_have_real_content(): void
    {
        $course = $this->course();
        $lessons = Lesson::whereIn('module_id', $course->modules()->pluck('id'))->get();

        foreach ($lessons as $lesson) {
            $this->assertNotEmpty($lesson->title, 'درس بدون عنوان');
            $this->assertGreaterThan(50, strlen($lesson->content), "محتوى قصير جداً: {$lesson->title}");
            $this->assertGreaterThan(0, $lesson->duration_minutes);
        }
    }

    public function test_course_has_multiple_modules(): void
    {
        $this->assertGreaterThanOrEqual(4, $this->course()->modules()->count());
    }

    public function test_student_can_open_course_player_with_free_content(): void
    {
        // الدورة تحتوي دروساً مجانية → مفتوحة للطالب بلا التحاق
        $this->actingAs($this->makeStudent())
            ->get('/student/course-player?courseId=' . $this->course()->id)
            ->assertOk()
            ->assertSee('أساسيات التمريض');
    }

    public function test_unenrolled_student_can_watch_free_lesson(): void
    {
        $course = $this->course();
        $freeLesson = Lesson::whereIn('module_id', $course->modules()->pluck('id'))
            ->where('is_free', true)->firstOrFail();

        $response = Livewire::actingAs($this->makeStudent())
            ->withQueryParams(['courseId' => $course->id])
            ->test(CoursePlayer::class)
            ->call('selectLesson', $freeLesson->id);

        $lesson = $response->get('currentLesson');
        $this->assertNotNull($lesson, 'الدرس المجاني يجب أن يُعرض للطالب غير المسجل');
        $this->assertSame($freeLesson->id, $lesson->id);
    }

    public function test_unenrolled_student_cannot_watch_paid_lesson(): void
    {
        $course = $this->course();
        $paidLesson = Lesson::whereIn('module_id', $course->modules()->pluck('id'))
            ->where('is_free', false)->firstOrFail();

        Livewire::actingAs($this->makeStudent())
            ->withQueryParams(['courseId' => $course->id])
            ->test(CoursePlayer::class)
            ->call('selectLesson', $paidLesson->id)
            ->assertForbidden();
    }

    public function test_seeder_is_idempotent(): void
    {
        $before = Course::where('slug', 'nursing-fundamentals')->count();
        $this->seed(NursingCourseSeeder::class);
        $after = Course::where('slug', 'nursing-fundamentals')->count();

        $this->assertSame($before, $after, 'إعادة التشغيل يجب ألا تكرر الدورة');
    }

    public function test_instructor_account_created(): void
    {
        $user = User::where('email', 'nurse.instructor@lms.local')->firstOrFail();
        $this->assertSame('instructor', $user->role->slug);
        $this->assertTrue($user->is_active);
    }

    public function test_no_cache_headers_on_login(): void
    {
        $response = $this->get('/login');
        $response->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_logout_response_has_no_cache_headers(): void
    {
        $user = $this->makeStudent();
        $response = $this->actingAs($user)->post('/logout');
        $response->assertRedirect('/login');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
