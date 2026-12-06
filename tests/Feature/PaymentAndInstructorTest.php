<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\PaymentWallet;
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

class PaymentAndInstructorTest extends TestCase
{
    use RefreshDatabase;

    private Role $instructorRole;
    private Role $studentRole;
    private Role $adminRole;
    private User $instructor;
    private User $student;
    private User $admin;
    private Specialty $specialty;
    private CourseLevel $level;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(CourseLevelSeeder::class);

        $this->instructorRole = Role::where('slug', 'instructor')->firstOrFail();
        $this->studentRole = Role::where('slug', 'student')->firstOrFail();
        $this->adminRole = Role::where('slug', 'admin')->firstOrFail();

        $this->instructor = User::factory()->create([
            'role_id' => $this->instructorRole->id,
            'is_active' => true,
        ]);
        $this->student = User::factory()->create([
            'role_id' => $this->studentRole->id,
            'is_active' => true,
        ]);
        $this->admin = User::factory()->create([
            'role_id' => $this->adminRole->id,
            'is_active' => true,
        ]);

        $this->specialty = Specialty::create([
            'name' => 'تمريض',
            'slug' => 'nurs-pay-'.uniqid(),
            'status' => 'active',
        ]);
        $this->level = CourseLevel::where('slug', 'beginner')->firstOrFail();
    }

    private function makePaidCourse(array $attrs = []): Course
    {
        return Course::create(array_merge([
            'specialty_id' => $this->specialty->id,
            'level_id' => $this->level->id,
            'instructor_id' => $this->instructor->id,
            'title' => 'دورة مدفوعة',
            'short_description' => 'وصف',
            'detailed_description' => 'تفصيل',
            'hours' => 10,
            'type' => 'paid',
            'price' => 5000,
            'status' => 'published',
            'enrollment_open' => true,
        ], $attrs));
    }

    private function makeFreeCourse(array $attrs = []): Course
    {
        return Course::create(array_merge([
            'specialty_id' => $this->specialty->id,
            'level_id' => $this->level->id,
            'instructor_id' => $this->instructor->id,
            'title' => 'دورة مجانية',
            'short_description' => 'وصف',
            'detailed_description' => 'تفصيل',
            'hours' => 5,
            'type' => 'free',
            'price' => 0,
            'status' => 'published',
            'enrollment_open' => true,
        ], $attrs));
    }

    private function makeWallet(): PaymentWallet
    {
        return PaymentWallet::create([
            'name' => 'محفظة تجريبية',
            'number' => '777000111',
            'provider' => 'مشاتل',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    // ===== إنشاء دورة للمدرب =====

    public function test_instructor_role_has_create_permission_after_seed(): void
    {
        $this->instructor->refresh();
        $this->assertTrue($this->instructor->can('create', Course::class));
    }

    public function test_student_cannot_create_course(): void
    {
        $this->assertFalse($this->student->can('create', Course::class));
    }

    public function test_instructor_can_open_create_course_page(): void
    {
        $this->actingAs($this->instructor)
            ->get('/instructor/create-course')
            ->assertOk()
            ->assertSee('إنشاء دورة جديدة');
    }

    public function test_guest_redirected_from_create_course(): void
    {
        $this->get('/instructor/create-course')->assertRedirect();
    }

    public function test_instructor_creates_course_as_draft_owned_by_self(): void
    {
        Livewire::actingAs($this->instructor)
            ->test(\App\Filament\Instructor\Pages\CreateCourse::class)
            ->fillForm([
                'title' => 'دورة المدرب الجديدة',
                'specialty_id' => $this->specialty->id,
                'level_id' => $this->level->id,
                'hours' => 8,
                'type' => 'free',
                'short_description' => 'وصف مختصر',
                'detailed_description' => 'وصف تفصيلي كامل',
            ])
            ->call('createCourse')
            ->assertHasNoErrors();

        $course = Course::where('title', 'دورة المدرب الجديدة')->first();
        $this->assertNotNull($course);
        $this->assertSame('draft', $course->status->value);
        $this->assertSame($this->instructor->id, $course->instructor_id);
        $this->assertFalse($course->enrollment_open);
    }

    public function test_instructor_paid_course_requires_price(): void
    {
        Livewire::actingAs($this->instructor)
            ->test(\App\Filament\Instructor\Pages\CreateCourse::class)
            ->fillForm([
                'title' => 'مدفوعة بدون سعر',
                'specialty_id' => $this->specialty->id,
                'level_id' => $this->level->id,
                'hours' => 8,
                'type' => 'paid',
                'price' => null,
                'short_description' => 'وصف',
                'detailed_description' => 'تفصيل',
            ])
            ->call('createCourse')
            ->assertHasErrors(['data.price']);
    }

    // ===== الدفع =====

    public function test_paid_course_blocks_free_enrollment_request(): void
    {
        $course = $this->makePaidCourse();

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        app(\App\Services\EnrollmentService::class)->request($this->student, $course);
    }

    public function test_free_course_enrollment_still_works(): void
    {
        $course = $this->makeFreeCourse();

        $enrollment = app(\App\Services\EnrollmentService::class)->request($this->student, $course);

        $this->assertSame(EnrollmentStatus::Pending, $enrollment->status);
    }

    public function test_student_can_open_pay_course_page(): void
    {
        $course = $this->makePaidCourse();
        $this->makeWallet();

        $this->actingAs($this->student)
            ->get('/student/pay-course?courseId='.$course->id)
            ->assertOk()
            ->assertSee('الدفع والالتحاق')
            ->assertSee('777000111');
    }

    public function test_pay_course_page_rejects_free_course(): void
    {
        $course = $this->makeFreeCourse();

        $this->actingAs($this->student)
            ->get('/student/pay-course?courseId='.$course->id)
            ->assertForbidden();
    }

    public function test_empty_wallets_show_empty_state(): void
    {
        $course = $this->makePaidCourse();

        $this->actingAs($this->student)
            ->get('/student/pay-course?courseId='.$course->id)
            ->assertOk()
            ->assertSee('لم تُضف محافظ الدفع بعد');
    }

    public function test_payment_submit_creates_payment_and_pending_enrollment(): void
    {
        Storage::fake('local');
        $course = $this->makePaidCourse();
        $wallet = $this->makeWallet();

        $file = UploadedFile::fake()->image('receipt.jpg', 400, 300);

        $payment = app(\App\Services\PaymentService::class)->submit(
            $this->student,
            $course,
            $wallet,
            $file,
            'رقم عملية 123'
        );

        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertDatabaseHas('payments', [
            'user_id' => $this->student->id,
            'course_id' => $course->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('enrollments', [
            'user_id' => $this->student->id,
            'course_id' => $course->id,
            'status' => 'pending',
        ]);
    }

    public function test_duplicate_pending_payment_blocked(): void
    {
        Storage::fake('local');
        $course = $this->makePaidCourse();
        $wallet = $this->makeWallet();
        $file = UploadedFile::fake()->image('receipt.jpg', 100, 100);

        $service = app(\App\Services\PaymentService::class);
        $service->submit($this->student, $course, $wallet, $file);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->submit($this->student, $course, $wallet, $file);
    }

    public function test_approving_payment_enrolls_student(): void
    {
        Storage::fake('local');
        $course = $this->makePaidCourse();
        $wallet = $this->makeWallet();
        $file = UploadedFile::fake()->image('receipt.jpg', 100, 100);

        $service = app(\App\Services\PaymentService::class);
        $payment = $service->submit($this->student, $course, $wallet, $file);

        $service->approve($payment, $this->admin, 'تم التحقق');

        $this->assertSame(PaymentStatus::Approved, $payment->fresh()->status);
        $this->assertDatabaseHas('enrollments', [
            'user_id' => $this->student->id,
            'course_id' => $course->id,
            'status' => 'approved',
        ]);
    }

    public function test_rejecting_payment_rejects_enrollment(): void
    {
        Storage::fake('local');
        $course = $this->makePaidCourse();
        $wallet = $this->makeWallet();
        $file = UploadedFile::fake()->image('receipt.jpg', 100, 100);

        $service = app(\App\Services\PaymentService::class);
        $payment = $service->submit($this->student, $course, $wallet, $file);

        $service->reject($payment, $this->admin, 'صورة غير واضحة');

        $this->assertSame(PaymentStatus::Rejected, $payment->fresh()->status);
        $this->assertDatabaseHas('enrollments', [
            'user_id' => $this->student->id,
            'course_id' => $course->id,
            'status' => 'rejected',
        ]);
    }

    public function test_course_instructor_can_approve_payment(): void
    {
        Storage::fake('local');
        $course = $this->makePaidCourse();
        $wallet = $this->makeWallet();
        $file = UploadedFile::fake()->image('receipt.jpg', 100, 100);

        $service = app(\App\Services\PaymentService::class);
        $payment = $service->submit($this->student, $course, $wallet, $file);

        $service->approve($payment, $this->instructor);

        $this->assertSame(PaymentStatus::Approved, $payment->fresh()->status);
    }

    public function test_unrelated_instructor_cannot_review_payment(): void
    {
        Storage::fake('local');
        $course = $this->makePaidCourse();
        $wallet = $this->makeWallet();
        $file = UploadedFile::fake()->image('receipt.jpg', 100, 100);

        $other = User::factory()->create([
            'role_id' => $this->instructorRole->id,
            'is_active' => true,
        ]);

        $service = app(\App\Services\PaymentService::class);
        $payment = $service->submit($this->student, $course, $wallet, $file);

        try {
            $service->approve($payment, $other);
            $this->fail('Expected 403 for unrelated instructor');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_cannot_approve_enrollment_on_paid_course_without_payment(): void
    {
        $course = $this->makePaidCourse();

        // تسجيل معلّق يُنشأ يدوياً (بيانات قديمة) بدون دفعة
        $enrollment = Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Pending,
            'enrolled_at' => now(),
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        app(\App\Services\EnrollmentService::class)->approve($enrollment);
    }

    public function test_admin_can_approve_enrollment_on_paid_course_after_payment(): void
    {
        Storage::fake('local');
        $course = $this->makePaidCourse();
        $wallet = $this->makeWallet();
        $file = UploadedFile::fake()->image('receipt.jpg', 100, 100);

        $service = app(\App\Services\PaymentService::class);
        $payment = $service->submit($this->student, $course, $wallet, $file);
        $service->approve($payment, $this->admin);

        $enrollment = Enrollment::where('user_id', $this->student->id)
            ->where('course_id', $course->id)
            ->firstOrFail();

        $this->assertSame(EnrollmentStatus::Approved, $enrollment->status);
    }

    // ===== واجهات =====

    public function test_available_courses_shows_pay_button_for_paid_course(): void
    {
        $this->makePaidCourse();

        $this->actingAs($this->student)
            ->get('/student/available-courses')
            ->assertOk()
            ->assertSee('الدفع والالتحاق')
            ->assertSee('5,000');
    }

    public function test_public_course_page_shows_pay_cta(): void
    {
        $course = $this->makePaidCourse(['slug' => 'paid-public-'.uniqid()]);

        $this->actingAs($this->student)
            ->get('/courses/'.$course->slug)
            ->assertOk()
            ->assertSee('ادفع والتحق بالدورة');
    }

    public function test_admin_payments_page_loads(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/payments')
            ->assertOk()
            ->assertSee('المدفوعات');
    }

    public function test_admin_payments_list_renders_with_existing_payment_row(): void
    {
        Storage::fake('local');
        $course = $this->makePaidCourse();
        $wallet = $this->makeWallet();
        $file = UploadedFile::fake()->image('receipt.jpg', 100, 100);

        app(\App\Services\PaymentService::class)->submit($this->student, $course, $wallet, $file);

        $this->actingAs($this->admin)
            ->get('/admin/payments')
            ->assertOk()
            ->assertSee('المدفوعات')
            ->assertSee('دورة مدفوعة');
    }

    public function test_admin_payment_wallets_page_loads(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/payment-wallets')
            ->assertOk()
            ->assertSee('محافظ الدفع');
    }

    public function test_admin_can_open_create_wallet_form(): void
    {
        // Regression: TextInput::dir() caused 500 — must use extraInputAttributes
        $this->actingAs($this->admin)
            ->get('/admin/payment-wallets/create')
            ->assertOk()
            ->assertSee('رقم المحفظة');
    }

    public function test_admin_can_edit_wallet_form(): void
    {
        $wallet = \App\Models\PaymentWallet::create([
            'name' => 'محفظة',
            'number' => '777123456',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/payment-wallets/'.$wallet->id.'/edit')
            ->assertOk()
            ->assertSee('777123456');
    }

    public function test_student_payments_nav_without_course_shows_picker(): void
    {
        // Regression: /student/pay-course without courseId returned 404
        $this->actingAs($this->student)
            ->get('/student/pay-course')
            ->assertOk()
            ->assertSee('اختر دورة مدفوعة');
    }

    public function test_student_payments_picker_lists_paid_courses(): void
    {
        $course = $this->makePaidCourse();

        $this->actingAs($this->student)
            ->get('/student/pay-course')
            ->assertOk()
            ->assertSee($course->title)
            ->assertSee('courseId='.$course->id, false);
    }

    public function test_student_payments_picker_empty_state(): void
    {
        $this->actingAs($this->student)
            ->get('/student/pay-course')
            ->assertOk()
            ->assertSee('لا توجد دورات مدفوعة');
    }

    public function test_create_course_validation_messages_in_arabic(): void
    {
        Livewire::actingAs($this->instructor)
            ->test(\App\Filament\Instructor\Pages\CreateCourse::class)
            ->set('data.title', 'دورة')
            ->call('createCourse')
            ->assertHasErrors(['data.specialty_id'])
            ->assertSee('حقل التخصص مطلوب', false);
    }

    public function test_create_course_uses_native_selects_in_html(): void
    {
        // Regression: custom Filament select showed labels but Livewire never received values
        $html = $this->actingAs($this->instructor)->get('/instructor/create-course')->getContent();
        $nativeCount = preg_match_all('/<select[^>]*wire:model/', $html);
        $this->assertGreaterThanOrEqual(3, $nativeCount, 'Expected native wire:model selects for specialty/level/type');
    }

    public function test_pay_course_wallet_is_native_select_with_amount_shown(): void
    {
        \App\Models\PaymentWallet::create(['name' => 'محفظة', 'number' => '123', 'is_active' => true]);
        $course = $this->makePaidCourse();
        $html = $this->actingAs($this->student)
            ->get('/student/pay-course?courseId='.$course->id)
            ->getContent();

        $this->assertStringContainsString('wallet_id', $html);
        $this->assertGreaterThanOrEqual(
            1,
            preg_match_all('/<select[^>]*wire:model/', $html),
            'Wallet must be a native select so mobile browsers sync state'
        );
        // المبلغ المعطّل يجب أن يظهر السعر
        $this->assertStringContainsString((string) (int) $course->price, $html);
    }

    public function test_pay_wallet_state_syncs_before_submit(): void
    {
        $wallet = \App\Models\PaymentWallet::create([
            'name' => 'محفظة',
            'number' => '777',
            'is_active' => true,
        ]);
        $course = $this->makePaidCourse();

        $component = Livewire::actingAs($this->student)
            ->test(\App\Filament\Student\Pages\PayCourse::class, ['courseId' => $course->id]);

        $component->set('data.wallet_id', (string) $wallet->id);
        $component->set('data.notes', 'رقم العملية 999');

        $data = $component->get('data');
        $this->assertNotEmpty($data['wallet_id'], 'wallet_id must be in Livewire state before submit');
        $this->assertSame((string) $wallet->id, (string) $data['wallet_id']);
    }

    public function test_create_course_markdown_state_key_exists_after_mount(): void
    {
        // Regression: EasyMDE showed text but required failed — $entangle never bound
        // because mount() did not fill() so data.detailed_description was undefined.
        $component = Livewire::actingAs($this->instructor)
            ->test(\App\Filament\Instructor\Pages\CreateCourse::class);

        $data = $component->get('data');
        $this->assertArrayHasKey(
            'detailed_description',
            $data,
            'detailed_description key must exist after mount so MarkdownEditor $entangle can bind'
        );
        $this->assertArrayHasKey('short_description', $data);
        $this->assertArrayHasKey('title', $data);

        $html = $this->actingAs($this->instructor)
            ->get('/instructor/create-course')
            ->getContent();

        $this->assertStringContainsString(
            'data.detailed_description',
            $html,
            'Rendered page must reference detailed_description for the markdown entangle binding'
        );
        // Plain ->live() yields $entangle(path, true) so EasyMDE changes push to Livewire
        $this->assertStringContainsString(
            "$" . "entangle('data.detailed_description', true)",
            $html,
            'detailed_description must use live entangle (second arg true) so browser content reaches Livewire'
        );
    }

    public function test_create_course_selects_sync_with_live_state(): void
    {
        // Regression: selects showed labels but validation failed (state not synced)
        $component = Livewire::actingAs($this->instructor)
            ->test(\App\Filament\Instructor\Pages\CreateCourse::class);

        $component->set('data.title', 'تاريخ التمريض');
        $component->set('data.specialty_id', (string) $this->specialty->id);
        $component->set('data.level_id', (string) $this->level->id);
        $component->set('data.hours', 15);
        $component->set('data.type', 'paid');
        $component->set('data.price', 5000);
        $component->set('data.short_description', 'وصف مختصر');
        $component->set('data.detailed_description', 'وصف تفصيلي كامل');

        $data = $component->get('data');
        $this->assertNotEmpty($data['specialty_id']);
        $this->assertNotEmpty($data['type']);

        $component->call('createCourse')->assertHasNoErrors();

        $this->assertNotNull(Course::where('title', 'تاريخ التمريض')->first());
    }

    public function test_receipt_download_permissions(): void
    {
        Storage::fake('local');
        $course = $this->makePaidCourse();
        $wallet = $this->makeWallet();
        $file = UploadedFile::fake()->image('receipt.jpg', 100, 100);

        $payment = app(\App\Services\PaymentService::class)
            ->submit($this->student, $course, $wallet, $file);

        // الطالب صاحب الدفعة
        $this->actingAs($this->student)
            ->get('/admin/payments/'.$payment->id.'/receipt')
            ->assertOk();

        // طالب آخر ممنوع
        $other = User::factory()->create([
            'role_id' => $this->studentRole->id,
            'is_active' => true,
        ]);
        $this->actingAs($other)
            ->get('/admin/payments/'.$payment->id.'/receipt')
            ->assertForbidden();

        // زائر — يُمنع (إعادة توجيه للدخول أو 403 بحسب إعداد المصادقة)
        $guestResponse = $this->get('/admin/payments/'.$payment->id.'/receipt');
        $this->assertTrue(
            in_array($guestResponse->getStatusCode(), [302, 401, 403], true),
            'Guest must not download receipt, got '.$guestResponse->getStatusCode()
        );
    }

    public function test_migrated_wallets_have_no_fake_data(): void
    {
        $this->assertSame(0, PaymentWallet::count());
    }
}
