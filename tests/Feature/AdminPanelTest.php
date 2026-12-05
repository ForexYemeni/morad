<?php

namespace Tests\Feature;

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

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(CourseLevelSeeder::class);
        $this->admin = User::factory()->create([
            'role_id' => Role::where('slug', 'admin')->first()->id,
        ]);
    }

    public function test_admin_dashboard_loads_with_stats(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin');
        $response->assertOk();

        // الإحصائيات تُحمّل عبر Livewire ( كسولة ) — نتحقق من تسجيل الـ widget
        $this->assertStringContainsString('StatsOverview', $response->getContent());

        // اختبار مباشر لمحتوى الإحصائيات
        Livewire::actingAs($this->admin)
            ->test(\App\Filament\Widgets\StatsOverview::class)
            ->assertSee('إجمالي المتدربين')
            ->assertSee('إجمالي الدورات')
            ->assertSee('إجمالي التسجيلات');
    }

    public function test_users_list_page_loads(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('المستخدمون');
    }

    public function test_students_list_page_loads(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/students')
            ->assertOk()
            ->assertSee('الطلاب');
    }

    public function test_instructors_list_page_loads(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/instructors')
            ->assertOk()
            ->assertSee('المدربون');
    }

    public function test_courses_list_page_loads(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/courses')
            ->assertOk()
            ->assertSee('الدورات');
    }

    public function test_specialties_list_page_loads(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/specialties')
            ->assertOk()
            ->assertSee('التخصصات');
    }

    public function test_levels_list_page_loads(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/course-levels')
            ->assertOk()
            ->assertSee('المستويات');
    }

    public function test_modules_list_page_loads(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/course-modules')
            ->assertOk()
            ->assertSee('الوحدات');
    }

    public function test_lessons_list_page_loads(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/lessons')
            ->assertOk()
            ->assertSee('الدروس');
    }

    public function test_enrollments_list_page_loads(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/enrollments')
            ->assertOk()
            ->assertSee('التسجيلات');
    }

    public function test_student_progress_page_loads(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/student-progress')
            ->assertOk()
            ->assertSee('متابعة تقدم الطلاب');
    }

    public function test_activity_logs_page_loads(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/activity-logs')
            ->assertOk()
            ->assertSee('سجل النشاط');
    }

    // ===== إنشاء تخصص عبر Livewire =====

    public function test_admin_can_create_specialty_via_form(): void
    {
        Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\Specialties\Pages\CreateSpecialty::class)
            ->fillForm([
                'name' => 'الذكاء الاصطناعي',
                'slug' => 'ai',
                'description' => 'دورة في الذكاء الاصطناعي',
                'status' => 'active',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('specialties', ['name' => 'الذكاء الاصطناعي', 'slug' => 'ai']);
    }

    // ===== إنشاء مستوى =====

    public function test_admin_can_create_course_level(): void
    {
        Livewire::actingAs($this->admin)
            ->test(\App\Filament\Resources\CourseLevels\Pages\CreateCourseLevel::class)
            ->fillForm([
                'name' => 'خبير',
                'slug' => 'expert',
                'position' => 5,
                'description' => 'مستوى خبير',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('course_levels', ['slug' => 'expert']);
    }

    // ===== منع النشر الناقص =====

    public function test_incomplete_course_cannot_be_published(): void
    {
        $specialty = Specialty::create(['name' => 'شبكات', 'slug' => 'net', 'status' => 'active']);
        $level = CourseLevel::first();

        $incomplete = Course::create([
            'title' => 'دورة ناقصة',
            'slug' => 'incomplete-'.uniqid(),
            'specialty_id' => $specialty->id,
            'level_id' => $level->id,
            // بدون مدرب وبدون ساعات
            'hours' => 0,
            'status' => 'draft',
        ]);

        $this->assertFalse($incomplete->isReadyToPublish());
    }

    // ===== فلترة الطلاب عن غيرهم =====

    public function test_students_page_shows_only_students(): void
    {
        $instructor = User::factory()->create([
            'role_id' => Role::where('slug', 'instructor')->first()->id,
            'name' => 'مدرب خاص جداً XYZ',
        ]);
        $student = User::factory()->create([
            'role_id' => Role::where('slug', 'student')->first()->id,
            'name' => 'طالب خاص جداً ABC',
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/students');
        $response->assertOk();
        $response->assertSee('طالب خاص جداً ABC');
        $response->assertDontSee('مدرب خاص جداً XYZ');
    }
}
