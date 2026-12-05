<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\AccreditationReportService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccreditationReadinessTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->admin = User::factory()->create([
            'role_id' => Role::where('slug', 'admin')->first()->id,
        ]);
    }

    // ===== الصفحات العامة =====

    public function test_about_page_is_public_and_rich(): void
    {
        $response = $this->get('/about');
        $response->assertOk();
        $response->assertSee('Medvion للتدريب الصحي');
        $response->assertSee('دورات احترافية');
        $response->assertSee('شهادات موثّقة');
        $response->assertSee('/terms');
        $response->assertSee('/privacy');
    }

    public function test_terms_page_is_public(): void
    {
        $response = $this->get('/terms');
        $response->assertOk();
        $response->assertSee('شروط الاستخدام');
        $response->assertSee('الهوية');
        $response->assertSee('الشهادات');
    }

    public function test_privacy_page_is_public(): void
    {
        $response = $this->get('/privacy');
        $response->assertOk();
        $response->assertSee('سياسة الخصوصية');
        $response->assertSee('رقم الهوية');
        $response->assertSee('ملفات تعريف الارتباط');
    }

    public function test_public_pages_have_no_auth_requirement(): void
    {
        $this->get('/about')->assertOk();
        $this->get('/terms')->assertOk();
        $this->get('/privacy')->assertOk();
    }

    public function test_public_pages_linked_from_footer_style(): void
    {
        $about = $this->get('/about')->getContent();
        $this->assertStringContainsString('شروط الاستخدام', $about);
        $this->assertStringContainsString('سياسة الخصوصية', $about);
        $this->assertStringContainsString('التحقق من الشهادات', $about);
    }

    // ===== تقرير الاعتماد =====

    public function test_report_stats_structure(): void
    {
        $stats = app(AccreditationReportService::class)->stats();

        $this->assertArrayHasKey('students', $stats);
        $this->assertArrayHasKey('instructors', $stats);
        $this->assertArrayHasKey('courses_published', $stats);
        $this->assertArrayHasKey('enrollments', $stats);
        $this->assertArrayHasKey('exams', $stats);
        $this->assertArrayHasKey('exam_attempts', $stats);
        $this->assertArrayHasKey('certificates_valid', $stats);
        $this->assertArrayHasKey('certificates_revoked', $stats);
        $this->assertIsInt($stats['students']);
        $this->assertNotNull($stats['generated_at']);
    }

    public function test_report_stats_counts_real_data(): void
    {
        // طالبان + مدرب
        User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id]);
        User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id]);
        User::factory()->create(['role_id' => Role::where('slug', 'instructor')->first()->id]);

        $stats = app(AccreditationReportService::class)->stats();

        $this->assertSame(2, $stats['students']);
        $this->assertSame(1, $stats['instructors']);
    }

    public function test_report_pdf_generates_valid_file(): void
    {
        $path = app(AccreditationReportService::class)->generatePdf();

        $this->assertFileExists($path);
        $this->assertGreaterThan(2000, filesize($path), 'تقرير الاعتماد يجب ألا يكون فارغاً');

        $head = file_get_contents($path, false, null, 0, 5);
        $this->assertSame('%PDF-', $head);
    }

    public function test_admin_can_download_accreditation_report(): void
    {
        $response = $this->actingAs($this->admin)
            ->get('/admin/accreditation-report');

        $response->assertOk();
        $this->assertStringContainsString('pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('accreditation', $response->headers->get('content-disposition'));
    }

    public function test_non_admin_cannot_download_report(): void
    {
        $instructor = User::factory()->create([
            'role_id' => Role::where('slug', 'instructor')->first()->id,
        ]);

        $this->actingAs($instructor)
            ->get('/admin/accreditation-report')
            ->assertForbidden();
    }

    public function test_guest_cannot_download_report(): void
    {
        $this->get('/admin/accreditation-report')->assertRedirect();
    }

    public function test_report_download_writes_audit_log(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/accreditation-report')
            ->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'export.record',
        ]);
    }

    // ===== روابط التحقق لا تزال تعمل =====

    public function test_verify_endpoint_still_public(): void
    {
        $this->get('/verify/MEDV-NONE-ATALL')->assertOk();
    }
}
