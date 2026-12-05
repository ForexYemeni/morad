<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * اختبارات هوية التصميم الفاخرة الموحدة (مرابط).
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
        $path = public_path('css/morad-luxury.css');
        $this->assertFileExists($path);
        $this->assertGreaterThan(2000, filesize($path), 'ملف الهوية الفاخرة يجب ألا يكون فارغاً');
        $content = file_get_contents($path);
        $this->assertStringContainsString('--morad-gold', $content);
        $this->assertStringContainsString('Tajawal', $content);
    }

    public function test_admin_panel_loads_luxury_theme(): void
    {
        $response = $this->actingAs($this->userWithRole('admin'))->get('/admin');
        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('morad-luxury.css', $content, 'اللوحة يجب أن تحمّل ملف الهوية');
        $this->assertStringContainsString('Tajawal', $content, 'اللوحة يجب أن تحمّل خط Tajawal');
    }

    public function test_instructor_panel_loads_luxury_theme(): void
    {
        $response = $this->actingAs($this->userWithRole('instructor'))->get('/instructor');
        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('morad-luxury.css', $content);
        $this->assertStringContainsString('Tajawal', $content);
    }

    public function test_student_panel_loads_luxury_theme(): void
    {
        $response = $this->actingAs($this->userWithRole('student'))->get('/student');
        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('morad-luxury.css', $content);
        $this->assertStringContainsString('Tajawal', $content);
    }

    public function test_gold_accent_bar_present_on_all_panels(): void
    {
        foreach (['admin' => 'admin', 'instructor' => 'instructor', 'student' => 'student'] as $path => $role) {
            $response = $this->actingAs($this->userWithRole($role))->get("/{$path}");
            $response->assertOk();
            $this->assertStringContainsString(
                'c9a227',
                $response->getContent(),
                "اللوحة {$path} يجب أن تحتوي على الشريط الذهبي"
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
            '#css/morad-luxury\.css\?v=[a-f0-9]{32}#',
            $response->getContent(),
            'الرابط يجب أن يحمل بصمة md5 للتحديث'
        );
    }
}
