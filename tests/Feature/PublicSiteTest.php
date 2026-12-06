<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\HealthArticle;
use App\Models\CourseLevel;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use Database\Seeders\CourseLevelSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * الموقع العام + لوحة الطالب المخصّصة كما في صور Medvion المرجعية.
 */
class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    private Role $studentRole;
    private Role $adminRole;
    private Specialty $specialty;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(CourseLevelSeeder::class);

        $this->studentRole = Role::where('slug', 'student')->firstOrFail();
        $this->adminRole = Role::where('slug', 'admin')->firstOrFail();
        $this->specialty = Specialty::create([
            'name' => 'التمريض',
            'slug' => 'nursing-public',
            'status' => 'active',
        ]);
    }

    private function makeStudent(string $name = 'سارة أحمد', string $email = 'sara@test.local'): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'role_id' => $this->studentRole->id,
            'is_active' => true,
        ]);
    }

    private function makeCourse(array $attrs = []): Course
    {
        return Course::create(array_merge([
            'specialty_id' => $this->specialty->id,
            'level_id' => CourseLevel::where('slug', 'beginner')->first()->id,
            'title' => 'دورة مساعدة الممرض',
            'slug' => 'nurse-assistant-' . uniqid(),
            'hours' => 40,
            'type' => 'free',
            'level' => 'beginner',
            'status' => 'published',
        ], $attrs));
    }

    public function test_guest_homepage_renders_marketing_sections(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Medvion')
            ->assertSee('التدريب والتأهيل الصحي الرقمي')
            ->assertSee('مسارات تدريبية مصممة لك')
            ->assertSee('ابدأ من هنا')
            ->assertSee('شهادات معتمدة')
            ->assertSee('روابط سريعة')
            ->assertSee('جميع الحقوق محفوظة');
    }

    public function test_guest_courses_page_with_filters(): void
    {
        $this->get('/courses')
            ->assertOk()
            ->assertSee('الدورات التدريبية')
            ->assertSee('كل التخصصات')
            ->assertSee('التمريض')
            ->assertSee('مجانية')
            ->assertSee('تطبيق الفلاتر');
    }

    public function test_guest_course_detail_requires_published_course(): void
    {
        $this->get('/courses/does-not-exist')->assertNotFound();

        $draft = $this->makeCourse(['slug' => 'draft-course', 'status' => 'draft']);

        $this->get('/courses/' . $draft->slug)->assertNotFound();
    }

    public function test_guest_course_detail_renders_curriculum(): void
    {
        $course = $this->makeCourse([
            'title' => 'دورة مساعدة الممرض',
            'slug' => 'nurse-assistant-detail',
            'outcomes' => 'تطبيق عملي · تعقيم جيد',
        ]);

        $module = $course->modules()->create(['title' => 'الوحدة الأولى', 'order' => 1]);
        $module->lessons()->create(['title' => 'مقدمة في التمريض', 'order' => 1]);
        $module->lessons()->create(['title' => 'أساسيات العناية', 'order' => 2]);

        $this->get('/courses/' . $course->slug)
            ->assertOk()
            ->assertSee('دورة مساعدة الممرض')
            ->assertSee('الوحدة الأولى')
            ->assertSee('مقدمة في التمريض')
            ->assertSee('أساسيات العناية')
            ->assertSee('ماذا ستتعلم')
            ->assertSee('محتوى الدورة')
            ->assertSee('ابدأ التعلم الآن');
    }

    public function test_guest_tracks_page(): void
    {
        $this->get('/tracks')
            ->assertOk()
            ->assertSee('المسارات المهنية')
            ->assertSee('التمريض');
    }

    public function test_guest_header_links(): void
    {
        $this->get('/')
            ->assertSee('/courses', false)
            ->assertSee('/tracks', false)
            ->assertSee('/about', false)
            ->assertSee('/login', false)
            ->assertSee('/register', false);
    }

    public function test_student_dashboard_renders_custom_welcome(): void
    {
        $user = $this->makeStudent();

        $this->actingAs($user)->get('/student')
            ->assertOk()
            ->assertSee('مرحباً سارة')
            ->assertSee('الشهادات المكتسبة')
            ->assertSee('ساعات التدريب')
            ->assertSee('الدورات المكتملة')
            ->assertSee('الدورات المسجلة')
            ->assertSee('أهداف التدريب')
            ->assertSee('النشاط الأخير')
            ->assertSee('دورات مقترحة لك');
    }

    public function test_student_dashboard_shows_current_course_progress(): void
    {
        $user = $this->makeStudent('سارة أحمد', 'sara2@test.local');
        $course = $this->makeCourse(['slug' => 'current-course']);

        Enrollment::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'status' => 'approved',
        ]);

        $this->actingAs($user)->get('/student')
            ->assertOk()
            ->assertSee('الدورة الجارية')
            ->assertSee('دورة مساعدة الممرض')
            ->assertSee('متابعة التعلم');
    }

    public function test_student_dashboard_requires_student_role(): void
    {
        $admin = User::factory()->create([
            'role_id' => $this->adminRole->id,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get('/student')->assertForbidden();
    }

    public function test_student_home_redirects_non_students_to_their_panel(): void
    {
        $admin = User::factory()->create([
            'role_id' => $this->adminRole->id,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get('/')->assertRedirect('/admin');
    }

    public function test_guest_homepage_stats_come_from_real_db(): void
    {
        $this->makeCourse([
            'title' => 'دورة عامة',
            'slug' => 'general-public',
            'hours' => 10,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('التمريض')
            ->assertSee('دورة عامة');
    }

    public function test_guest_instructors_page(): void
    {
        User::factory()->create([
            'name' => 'د. منى الخبير',
            'role_id' => Role::where('slug', 'instructor')->first()->id,
            'is_active' => true,
        ]);

        $this->get('/instructors')
            ->assertOk()
            ->assertSee('المدربون المعتمدون')
            ->assertSee('د. منى الخبير')
            ->assertSee('مدرب معتمد');
    }

    public function test_guest_instructors_page_empty_state(): void
    {
        $this->get('/instructors')
            ->assertOk()
            ->assertSee('المدربون المعتمدون')
            ->assertSee('لا يوجد مدربون معتمدون بعد');
    }

    public function test_guest_health_platform_page(): void
    {
        $this->get('/health')
            ->assertOk()
            ->assertSee('منصة التثقيف الصحي')
            ->assertSee('أحدث المحتوى')
            ->assertSee('الأكثر قراءة')
            ->assertSee('لا يوجد محتوى منشور بعد');
    }

    public function test_guest_health_platform_shows_published_articles(): void
    {
        HealthArticle::create([
            'title' => 'نصائح لصحة القلب',
            'slug' => 'heart-tips',
            'excerpt' => 'دليل عملي للعناية بقلبك يومياً.',
            'category' => 'صحة القلب',
            'type' => 'article',
            'read_minutes' => 5,
            'status' => 'published',
            'published_at' => now(),
        ]);

        HealthArticle::create([
            'title' => 'مسودة غير منشورة',
            'slug' => 'draft-note',
            'status' => 'draft',
        ]);

        $this->get('/health')
            ->assertOk()
            ->assertSee('نصائح لصحة القلب')
            ->assertSee('صحة القلب')
            ->assertDontSee('مسودة غير منشورة');
    }

    public function test_guest_health_platform_category_filter(): void
    {
        HealthArticle::create([
            'title' => 'أساليب الحياة الصحية',
            'slug' => 'lifestyle',
            'category' => 'أساليب الحياة',
            'status' => 'published',
            'published_at' => now(),
        ]);
        HealthArticle::create([
            'title' => 'صحة النفس',
            'slug' => 'mental',
            'category' => 'الصحة النفسية',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get('/health?category=' . urlencode('الصحة النفسية'))
            ->assertOk()
            ->assertSee('صحة النفس')
            ->assertDontSee('أساليب الحياة الصحية');
    }

    public function test_header_links_instructors_and_health(): void
    {
        $this->get('/')
            ->assertSee('/instructors', false)
            ->assertSee('/health', false)
            ->assertSee('منصة التثقيف الصحي')
            ->assertSee('المدربون');
    }

    public function test_about_page_verify_link_uses_prompt(): void
    {
        $this->get('/about')
            ->assertOk()
            ->assertSee('promptSerial', false)
            ->assertDontSee('href="/verify"', false);
    }
}
