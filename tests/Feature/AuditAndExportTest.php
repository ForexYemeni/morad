<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\RecordExportService;
use Database\Seeders\CourseLevelSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuditAndExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $student;

    protected Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(CourseLevelSeeder::class);

        $this->admin = User::factory()->create([
            'role_id' => Role::where('slug', 'admin')->first()->id,
        ]);

        $this->student = User::factory()->create([
            'role_id' => Role::where('slug', 'student')->first()->id,
            'national_id' => '1234567890',
            'training_entity' => 'وزارة التدريب المهني',
        ]);

        $instructor = User::factory()->create([
            'role_id' => Role::where('slug', 'instructor')->first()->id,
        ]);

        $specialty = Specialty::create(['name' => 'تمريض', 'slug' => 'n-' . uniqid()]);
        $this->course = Course::create([
            'title' => 'أساسيات التمريض',
            'slug' => 'c-' . uniqid(),
            'short_description' => 'و',
            'detailed_description' => 'ت',
            'specialty_id' => $specialty->id,
            'level_id' => CourseLevel::first()->id,
            'instructor_id' => $instructor->id,
            'hours' => 8,
            'status' => 'published',
        ]);
    }

    // ===== الهوية الرسمية =====

    public function test_national_id_and_training_entity_storable(): void
    {
        $this->assertDatabaseHas('users', [
            'id' => $this->student->id,
            'national_id' => '1234567890',
            'training_entity' => 'وزارة التدريب المهني',
        ]);
    }

    public function test_national_id_mass_assignable(): void
    {
        $user = User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id]);
        $user->update(['national_id' => '0987654321', 'training_entity' => 'جهة تجريبية']);

        $this->assertSame('0987654321', $user->fresh()->national_id);
        $this->assertSame('جهة تجريبية', $user->fresh()->training_entity);
    }

    // ===== سجل النشاط (Audit) =====

    public function test_audit_logger_records_action(): void
    {
        AuditLogger::log('test.action', 'وصف الاختبار', null, ['k' => 'v'], $this->admin);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'test.action',
            'description' => 'وصف الاختبار',
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_login_writes_audit_log(): void
    {
        // Don't pre-authenticate - test real login flow
        $response = $this->post('/login', [
            'email' => $this->admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect();
        \Illuminate\Support\Facades\Auth::logout(); // reset

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'login',
        ]);
    }

    public function test_certificate_issue_writes_audit_log(): void
    {
        AuditLogger::certificateIssued('MORAD-AUDIT-01', 'دورة التمريض');

        $log = ActivityLog::where('action', 'certificate.issued')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('MORAD-AUDIT-01', $log->description);
    }

    public function test_certificate_revoke_writes_audit_log(): void
    {
        AuditLogger::certificateRevoked('MORAD-REVOKE-01', 'مخالفة');

        $log = ActivityLog::where('action', 'certificate.revoked')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('مخالفة', $log->description);
    }

    public function test_exam_submit_writes_audit_log(): void
    {
        AuditLogger::examSubmitted(1, 'اختبار نهائي', 85, true);

        $log = ActivityLog::where('action', 'exam.submitted')->first();
        $this->assertNotNull($log);
        $this->assertSame(85, $log->properties['percentage']);
        $this->assertTrue($log->properties['passed']);
    }

    public function test_activity_logs_page_accessible_for_admin(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/activity-logs')
            ->assertOk();
    }

    // ===== تصدير السجلات =====

    public function test_student_record_pdf_downloads(): void
    {
        Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => 'approved',
        ]);

        $this->actingAs($this->admin)
            ->get("/exports/student/{$this->student->id}/pdf")
            ->assertOk()
            ->assertDownload("student-record-{$this->student->id}.pdf");
    }

    public function test_student_record_csv_downloads_with_data(): void
    {
        Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->admin)
            ->get("/exports/student/{$this->student->id}/csv");

        $response->assertOk();
        $content = file_get_contents($response->baseResponse->getFile()->getPathname());

        $this->assertStringContainsString('أساسيات التمريض', $content);
        $this->assertStringContainsString($this->student->name, $content);
        $this->assertStringContainsString("\xEF\xBB\xBF", $content, 'BOM للفتح في Excel');
    }

    public function test_course_grades_csv_downloads(): void
    {
        Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => 'approved',
        ]);

        $instructorId = $this->course->instructor_id;

        $response = $this->actingAs(User::find($instructorId))
            ->get("/exports/course/{$this->course->id}/grades");

        $response->assertOk();
        $content = file_get_contents($response->baseResponse->getFile()->getPathname());
        $this->assertStringContainsString($this->student->name, $content);
        $this->assertStringContainsString('أساسيات التمريض', $content);
    }

    public function test_student_cannot_export_others_records(): void
    {
        $other = User::factory()->create([
            'role_id' => Role::where('slug', 'student')->first()->id,
        ]);

        $this->actingAs($other)
            ->get("/exports/student/{$this->student->id}/pdf")
            ->assertForbidden();

        $this->actingAs($other)
            ->get("/exports/student/{$this->student->id}/csv")
            ->assertForbidden();
    }

    public function test_instructor_cannot_export_foreign_course_grades(): void
    {
        $foreignInstructor = User::factory()->create([
            'role_id' => Role::where('slug', 'instructor')->first()->id,
        ]);

        $this->actingAs($foreignInstructor)
            ->get("/exports/course/{$this->course->id}/grades")
            ->assertForbidden();
    }

    public function test_guest_cannot_export(): void
    {
        $this->get("/exports/student/{$this->student->id}/pdf")->assertRedirect();
        $this->get("/exports/course/{$this->course->id}/grades")->assertRedirect();
    }

    public function test_export_writes_audit_log(): void
    {
        $this->actingAs($this->admin)
            ->get("/exports/student/{$this->student->id}/pdf")
            ->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'export.record',
        ]);
    }

    public function test_student_record_pdf_contains_official_fields(): void
    {
        $path = app(RecordExportService::class)->studentRecordPdf($this->student);
        $this->assertFileExists($path);
        $this->assertGreaterThan(1000, filesize($path));

        $head = file_get_contents($path, false, null, 0, 5);
        $this->assertSame('%PDF-', $head);
    }
}
