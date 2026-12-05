<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * اختبارات هوية التصميم الفاخرة الموحدة (Medvion).
 */
class LuxuryThemeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function userWithRole(string $slug): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', $slug)->first()->id,
        ]);
    }

    public function test_luxury_css_file_exists_and_is_not_empty(): void
    {
        $path = public_path('css/medvion.css');
        $this->assertFileExists($path);
        $this->assertGreaterThan(2000, filesize($path), 'ملف الهوية الفاخرة يجب ألا يكون فارغاً');
        $content = file_get_contents($path);
        $this->assertStringContainsString('--mv-blue', $content);
        $this->assertStringContainsString('#0A5BD8', $content, 'الأزرق المرجعي 0A5BD8 مطلوب');
        $this->assertStringContainsString('#00B3A6', $content, 'التركوازي المرجعي 00B3A6 مطلوب');
        $this->assertStringContainsString('#0F2D4A', $content, 'الكحلي المرجعي 0F2D4A مطلوب');
        $this->assertStringContainsString('Tajawal', $content);
    }

    public function test_admin_panel_loads_luxury_theme(): void
    {
        $response = $this->actingAs($this->userWithRole('admin'))->get('/admin');
        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('medvion.css', $content, 'اللوحة يجب أن تحمّل ملف الهوية');
        $this->assertStringContainsString('Tajawal', $content, 'اللوحة يجب أن تحمّل خط Tajawal');
    }

    public function test_instructor_panel_loads_luxury_theme(): void
    {
        $response = $this->actingAs($this->userWithRole('instructor'))->get('/instructor');
        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('medvion.css', $content);
        $this->assertStringContainsString('Tajawal', $content);
    }

    public function test_student_panel_loads_luxury_theme(): void
    {
        $response = $this->actingAs($this->userWithRole('student'))->get('/student');
        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('medvion.css', $content);
        $this->assertStringContainsString('Tajawal', $content);
    }

    public function test_accent_bar_present_on_all_panels(): void
    {
        foreach (['admin' => 'admin', 'instructor' => 'instructor', 'student' => 'student'] as $path => $role) {
            $response = $this->actingAs($this->userWithRole($role))->get("/{$path}");
            $response->assertOk();
            $this->assertStringContainsString(
                '0A5BD8',
                $response->getContent(),
                "اللوحة {$path} يجب أن تحتوي على الشريط الأزرق"
            );
        }
    }

    public function test_css_is_linked_with_fingerprint_on_all_panels(): void
    {
        // الـ tests لا تخدم الملفات الثابتة (وظيفة سيرفر الويب) —
        // نتحقق أن اللوحات تربط الملف بصيغة صحيحة بصمة md5
        $response = $this->actingAs($this->userWithRole('admin'))->get('/admin');
        $response->assertOk();
        $this->assertMatchesRegularExpression(
            '#css/medvion\.css\?v=[a-f0-9]{32}#',
            $response->getContent(),
            'الرابط يجب أن يحمل بصمة md5 للتحديث'
        );
    }

    public function test_login_page_has_animated_ecg_heartbeat(): void
    {
        $response = $this->get('/login');
        $response->assertOk();
        $content = $response->getContent();

        $this->assertStringContainsString('ecg-wrap', $content, 'صفحة الدخول يجب أن تتضمن خط ECG');
        $this->assertStringContainsString('stroke-dashoffset', $content, 'الرسم المتحرك لخط النبض مطلوب');
        $this->assertStringContainsString('mvHeartbeat', $content, 'نبض الشعار المتحرك مطلوب');
        $this->assertStringContainsString('animateMotion', $content, 'النقطة النابضة مطلوبة');
    }

    public function test_register_page_has_animated_ecg_heartbeat(): void
    {
        $response = $this->get('/register');
        $response->assertOk();
        $content = $response->getContent();

        $this->assertStringContainsString('ecg-wrap', $content, 'صفحة التسجيل يجب أن تتضمن خط ECG');
        $this->assertStringContainsString('stroke-dashoffset', $content);
        $this->assertStringContainsString('mvHeartbeat', $content);
    }

    public function test_guest_layout_has_footer_ecg_line(): void
    {
        $response = $this->get('/login');
        $this->assertStringContainsString('ecg-footer', $response->getContent());
    }

    public function test_admin_panel_primary_color_is_medvion_blue(): void
    {
        $provider = file_get_contents(app_path('Providers/Filament/AdminPanelProvider.php'));
        $this->assertStringContainsString("Color::hex('#0A5BD8')", $provider, 'الإدارة يجب أن تستخدم الأزرق Medvion المرجعي');
        $this->assertStringNotContainsString('Color::Amber', $provider, 'لا يجوز استخدام اللون القديم Amber');
    }

    public function test_all_panels_use_medvion_color_family(): void
    {
        $admin = file_get_contents(app_path('Providers/Filament/AdminPanelProvider.php'));
        $instructor = file_get_contents(app_path('Providers/Filament/InstructorPanelProvider.php'));
        $student = file_get_contents(app_path('Providers/Filament/StudentPanelProvider.php'));

        $this->assertStringContainsString("Color::hex('#0A5BD8')", $admin);
        $this->assertStringContainsString("Color::hex('#00B3A6')", $instructor);
        $this->assertStringContainsString("Color::hex('#0A5BD8')", $student);
        $this->assertStringContainsString("Color::hex('#00B3A6')", $admin);
        $this->assertStringContainsString("Color::hex('#00B3A6')", $student);

        foreach ([$admin, $instructor, $student] as $provider) {
            $this->assertStringNotContainsString('Color::Amber', $provider);
            $this->assertStringNotContainsString('Color::Indigo', $provider);
        }
    }
}
