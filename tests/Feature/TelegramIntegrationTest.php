<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\TelegramLink;
use App\Models\TelegramLinkCode;
use App\Models\User;
use Database\Seeders\CourseLevelSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $student;

    protected Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.telegram.token' => 'TEST_BOT_TOKEN']);
        $this->seed(RoleSeeder::class);
        $this->seed(CourseLevelSeeder::class);

        $this->student = User::factory()->create([
            'role_id' => Role::where('slug', 'student')->first()->id,
        ]);

        $instructor = User::factory()->create([
            'role_id' => Role::where('slug', 'instructor')->first()->id,
        ]);

        $specialty = Specialty::create(['name' => 'تمريض', 'slug' => 'tg-' . uniqid()]);
        $this->course = Course::create([
            'title' => 'أساسيات التمريض',
            'slug' => 'tg-c-' . uniqid(),
            'short_description' => 'و',
            'detailed_description' => 'ت',
            'specialty_id' => $specialty->id,
            'level_id' => CourseLevel::first()->id,
            'instructor_id' => $instructor->id,
            'hours' => 6,
            'status' => 'published',
        ]);
    }

    // ===== أكواد الربط =====

    public function test_generate_link_code(): void
    {
        $code = TelegramLinkCode::generateFor($this->student);

        $this->assertMatchesRegularExpression('/^\\d{6}$/', $code->code);
        $this->assertSame($this->student->id, $code->user_id);
        $this->assertTrue($code->isUsable());
        $this->assertTrue($code->expires_at->isFuture());
    }

    public function test_generating_new_code_invalidates_old(): void
    {
        $c1 = TelegramLinkCode::generateFor($this->student);
        $c2 = TelegramLinkCode::generateFor($this->student);

        $this->assertNotSame($c1->code, $c2->code);
        $this->assertSame(1, TelegramLinkCode::where('user_id', $this->student->id)->count());
    }

    public function test_expired_code_not_usable(): void
    {
        $code = TelegramLinkCode::generateFor($this->student);
        $code->update(['expires_at' => now()->subMinute()]);

        $this->assertFalse($code->fresh()->isUsable());
    }

    // ===== ربط عبر API =====

    public function test_link_api_success(): void
    {
        $code = TelegramLinkCode::generateFor($this->student);

        $response = $this->postJson('/api/telegram/link', [
            'code' => $code->code,
            'chat_id' => '999888777',
            'username' => 'testuser',
        ]);

        $response->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('telegram_links', [
            'user_id' => $this->student->id,
            'telegram_chat_id' => '999888777',
            'telegram_username' => 'testuser',
        ]);

        $this->assertNotNull($code->fresh()->used_at, 'الكود يجب أن يُستخدم بعد الربط');
    }

    public function test_link_api_rejects_invalid_code(): void
    {
        $response = $this->postJson('/api/telegram/link', [
            'code' => '000000',
            'chat_id' => '111',
        ]);

        $response->assertStatus(422)->assertJson(['success' => false]);
        $this->assertDatabaseCount('telegram_links', 0);
    }

    public function test_link_api_rejects_reused_code(): void
    {
        $code = TelegramLinkCode::generateFor($this->student);
        $code->update(['used_at' => now()]);

        $response = $this->postJson('/api/telegram/link', [
            'code' => $code->code,
            'chat_id' => '111',
        ]);

        $response->assertStatus(422);
    }

    public function test_link_api_rejects_expired_code(): void
    {
        $code = TelegramLinkCode::generateFor($this->student);
        $code->update(['expires_at' => now()->subMinute()]);

        $response = $this->postJson('/api/telegram/link', [
            'code' => $code->code,
            'chat_id' => '111',
        ]);

        $response->assertStatus(422);
    }

    public function test_same_chat_id_relinks_to_new_user(): void
    {
        $other = User::factory()->create([
            'role_id' => Role::where('slug', 'student')->first()->id,
        ]);

        TelegramLink::create([
            'user_id' => $this->student->id,
            'telegram_chat_id' => '555666',
            'linked_at' => now(),
        ]);

        $code = TelegramLinkCode::generateFor($other);
        $this->postJson('/api/telegram/link', [
            'code' => $code->code,
            'chat_id' => '555666',
        ])->assertOk();

        // الرابط القديم حُذف — الجديد للأخر
        $this->assertSame($other->id, TelegramLink::where('telegram_chat_id', '555666')->first()->user_id);
        $this->assertSame(1, TelegramLink::count());
    }

    // ===== Webhook =====

    public function test_webhook_start_with_code_links_user(): void
    {
        $code = TelegramLinkCode::generateFor($this->student);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $response = $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => '777000111'],
                'from' => ['username' => 'nurse_bot_user'],
                'message_text' => "/start {$code->code}",
            ],
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('telegram_links', [
            'user_id' => $this->student->id,
            'telegram_chat_id' => '777000111',
        ]);
    }

    public function test_webhook_start_without_code_sends_welcome(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => '123456'],
                'message_text' => '/start',
            ],
        ])->assertOk();

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'sendMessage')
                && str_contains($request['text'], 'لربط حسابك');
        });
    }

    public function test_webhook_unlinked_courses_command(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => '999'],
                'message_text' => '/courses',
            ],
        ])->assertOk();

        Http::assertSent(function ($request) {
            return str_contains($request['text'], 'غير مرتبط');
        });
    }

    public function test_webhook_courses_command_for_linked_user(): void
    {
        TelegramLink::create([
            'user_id' => $this->student->id,
            'telegram_chat_id' => '444555',
            'linked_at' => now(),
        ]);

        Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => 'approved',
        ]);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => '444555'],
                'message_text' => '/courses',
            ],
        ])->assertOk();

        Http::assertSent(function ($request) {
            return str_contains($request['text'], 'أساسيات التمريض');
        });
    }

    public function test_webhook_unlink_command(): void
    {
        TelegramLink::create([
            'user_id' => $this->student->id,
            'telegram_chat_id' => '888999',
            'linked_at' => now(),
        ]);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => '888999'],
                'message_text' => '/unlink',
            ],
        ])->assertOk();

        $this->assertDatabaseMissing('telegram_links', ['telegram_chat_id' => '888999']);
    }

    public function test_webhook_rejects_bad_secret_when_configured(): void
    {
        config(['services.telegram.webhook_secret' => 'super-secret']);

        $this->postJson('/api/telegram/webhook', [
            'message' => ['chat' => ['id' => '1'], 'message_text' => '/start'],
        ])->assertForbidden();

        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'super-secret')
            ->postJson('/api/telegram/webhook', [
                'message' => ['chat' => ['id' => '1'], 'message_text' => '/start'],
            ])
            ->assertOk();
    }

    public function test_webhook_ignores_non_message_updates(): void
    {
        $this->postJson('/api/telegram/webhook', [
            'edited_message' => ['chat' => ['id' => '1']],
        ])->assertOk();

        $this->assertDatabaseCount('telegram_links', 0);
    }

    // ===== حالة الربط =====

    public function test_status_api_requires_auth(): void
    {
        $this->getJson('/api/telegram/status')->assertUnauthorized();
    }

    public function test_status_api_returns_linked_state(): void
    {
        TelegramLink::create([
            'user_id' => $this->student->id,
            'telegram_chat_id' => '100200',
            'telegram_username' => 'std',
            'linked_at' => now(),
        ]);

        $this->actingAs($this->student)
            ->getJson('/api/telegram/status')
            ->assertOk()
            ->assertJson([
                'linked' => true,
                'username' => 'std',
            ]);
    }

    // ===== واجهة الطالب =====

    public function test_student_can_open_telegram_link_page(): void
    {
        $this->actingAs($this->student)
            ->get('/student/telegram-link')
            ->assertOk()
            ->assertSee('ربط حساب تيليجرام');
    }

    public function test_guest_cannot_open_telegram_link_page(): void
    {
        $this->get('/student/telegram-link')->assertRedirect();
    }

    public function test_generate_code_via_page(): void
    {
        $this->actingAs($this->student)
            ->get('/student/telegram-link')
            ->assertOk();

        // عبر Livewire
        \Livewire\Livewire::actingAs($this->student)
            ->test(\App\Filament\Student\Pages\TelegramLinkPage::class)
            ->call('generateCode')
            ->assertSet('linkCode', fn ($v) => $v !== null && preg_match('/^\\d{6}$/', $v) === 1);
    }

    public function test_unlink_via_page(): void
    {
        TelegramLink::create([
            'user_id' => $this->student->id,
            'telegram_chat_id' => '555',
            'linked_at' => now(),
        ]);

        \Livewire\Livewire::actingAs($this->student)
            ->test(\App\Filament\Student\Pages\TelegramLinkPage::class)
            ->call('unlink')
            ->assertSet('isLinked', false);

        $this->assertDatabaseMissing('telegram_links', ['user_id' => $this->student->id]);
    }

    // ===== إرسال إشعارات =====

    public function test_notify_user_sends_to_linked_chat(): void
    {
        TelegramLink::create([
            'user_id' => $this->student->id,
            'telegram_chat_id' => '111222',
            'linked_at' => now(),
        ]);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        config(['services.telegram.token' => 'TEST_TOKEN_123']);

        $result = app(\App\Services\TelegramService::class)
            ->notifyUser($this->student, 'درس جديد متاح 🎉');

        $this->assertTrue($result);
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'TEST_TOKEN_123')
                && $request['chat_id'] === '111222';
        });
    }

    public function test_notify_unlinked_user_returns_false(): void
    {
        Http::fake();
        config(['services.telegram.token' => 'TEST_TOKEN']);

        $result = app(\App\Services\TelegramService::class)
            ->notifyUser($this->student, 'مرحباً');

        $this->assertFalse($result);
        Http::assertNothingSent();
    }

    public function test_send_without_token_fails_gracefully(): void
    {
        config(['services.telegram.token' => null]);
        Http::fake();

        $result = app(\App\Services\TelegramService::class)
            ->sendMessage('123', 'نص');

        $this->assertFalse($result);
        Http::assertNothingSent();
    }
}
