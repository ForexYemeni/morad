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
        \Illuminate\Support\Facades\Cache::flush();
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

    // ===== إعدادات الإدارة (توكن من حساب الإدارة) =====

    public function test_admin_can_open_telegram_settings_page(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::where('slug', 'admin')->first()->id,
        ]);

        $this->actingAs($admin)
            ->get('/admin/telegram-settings')
            ->assertOk()
            ->assertSee('إعدادات بوت تيليجرام');
    }

    public function test_student_cannot_open_telegram_settings_page(): void
    {
        $this->actingAs($this->student)
            ->get('/admin/telegram-settings')
            ->assertForbidden();
    }

    public function test_admin_saves_bot_token_to_settings(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::where('slug', 'admin')->first()->id,
        ]);

        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Pages\TelegramSettings::class)
            ->set('data.bot_token', 'ADMIN_TOKEN_123')
            ->call('testConnection');

        $this->assertSame(
            'ADMIN_TOKEN_123',
            \App\Models\Setting::get(\App\Services\TelegramService::SETTING_TOKEN)
        );
    }

    public function test_service_prefers_db_token_over_env(): void
    {
        config(['services.telegram.token' => 'ENV_TOKEN']);
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_TOKEN, 'DB_TOKEN');

        $service = app(\App\Services\TelegramService::class);
        $this->assertSame('DB_TOKEN', $service->botToken());
        $this->assertTrue($service->isConfigured());
    }

    public function test_test_connection_saves_bot_username(): void
    {
        config(['services.telegram.token' => null]);
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_TOKEN, 'TOK');

        Http::fake([
            'api.telegram.org/*/getMe' => Http::response([
                'ok' => true,
                'result' => [
                    'id' => 1,
                    'is_bot' => true,
                    'first_name' => 'Medvion',
                    'username' => 'MedvionBot',
                ],
            ], 200),
        ]);

        $result = app(\App\Services\TelegramService::class)->testConnection();

        $this->assertTrue($result['ok']);
        $this->assertSame(
            'MedvionBot',
            \App\Models\Setting::get(\App\Services\TelegramService::SETTING_USERNAME)
        );
    }

    public function test_register_webhook_calls_set_webhook(): void
    {
        config(['app.url' => 'https://example.com']);
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_TOKEN, 'TOK');
        \App\Models\Setting::forget(\App\Services\TelegramService::SETTING_SECRET);

        Http::fake([
            'api.telegram.org/*/setWebhook' => Http::response(['ok' => true], 200),
            'api.telegram.org/*/getWebhookInfo' => Http::response([
                'ok' => true,
                'result' => [
                    'url' => 'https://example.com/api/telegram/webhook',
                    'pending_update_count' => 0,
                ],
            ], 200),
        ]);

        $result = app(\App\Services\TelegramService::class)->registerWebhook();

        $this->assertTrue($result['ok']);
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'setWebhook')
                && str_contains($request['url'], 'https://example.com/api/telegram/webhook')
                && filled($request['secret_token']);
        });
        $this->assertNotNull(\App\Models\Setting::get(\App\Services\TelegramService::SETTING_SECRET));
    }

    // ===== تفعيل حقيقي كاملاً =====

    public function test_activate_full_success(): void
    {
        config(['app.url' => 'https://example.com']);
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_TOKEN, 'TOK');
        \App\Models\Setting::forget(\App\Services\TelegramService::SETTING_SECRET);

        Http::fake([
            'api.telegram.org/*/getMe' => Http::response([
                'ok' => true,
                'result' => ['id' => 1, 'is_bot' => true, 'first_name' => 'Medvion', 'username' => 'MedvionBot'],
            ], 200),
            'api.telegram.org/*/setWebhook' => Http::response(['ok' => true], 200),
            'api.telegram.org/*/getWebhookInfo' => Http::response([
                'ok' => true,
                'result' => [
                    'url' => 'https://example.com/api/telegram/webhook',
                    'pending_update_count' => 0,
                ],
            ], 200),
            // اختبار الاستقبال الذاتي يضرب رابط موقعنا
            'https://example.com/api/telegram/webhook' => Http::response(['ok' => true], 200),
        ]);

        $result = app(\App\Services\TelegramService::class)->activate();

        $this->assertTrue($result['ok'], $result['message'] ?? '');
        $this->assertSame('MedvionBot', \App\Models\Setting::get(\App\Services\TelegramService::SETTING_USERNAME));
        $this->assertNotNull(\App\Models\Setting::get(\App\Services\TelegramService::SETTING_SECRET));
        $this->assertTrue($result['self_test']['ok'] ?? false, $result['self_test']['message'] ?? '');
    }

    public function test_activate_fails_on_bad_token(): void
    {
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_TOKEN, 'BAD');

        Http::fake([
            'api.telegram.org/*/getMe' => Http::response(['ok' => false, 'description' => 'Unauthorized'], 401),
        ]);

        $result = app(\App\Services\TelegramService::class)->activate();

        $this->assertFalse($result['ok']);
        $this->assertSame('token', $result['step']);
    }

    public function test_full_status_reports_real_webhook_error(): void
    {
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_TOKEN, 'TOK');
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_USERNAME, 'MedvionBot');

        Http::fake([
            'api.telegram.org/*/getMe' => Http::response([
                'ok' => true,
                'result' => ['id' => 1, 'first_name' => 'Medvion', 'username' => 'MedvionBot'],
            ], 200),
            'api.telegram.org/*/getWebhookInfo' => Http::response([
                'ok' => true,
                'result' => [
                    'url' => 'https://wrong.example.com/api/telegram/webhook',
                    'pending_update_count' => 3,
                    'last_error_message' => 'Bad Request: expected HTTPS',
                    'last_error_date' => 1700000000,
                ],
            ], 200),
        ]);

        $status = app(\App\Services\TelegramService::class)->fullStatus();

        $this->assertTrue($status['token_ok']);
        $this->assertFalse($status['webhook_healthy']);
        $this->assertTrue($status['webhook']['has_error']);
        $this->assertStringContainsString('HTTPS', $status['webhook']['last_error']);
        $this->assertFalse($status['ready']);
    }

    public function test_admin_activate_button_wires_to_service(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::where('slug', 'admin')->first()->id,
        ]);

        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_TOKEN, 'TOK');

        config(['app.url' => 'http://localhost']);

        Http::fake([
            'api.telegram.org/*/getMe' => Http::response([
                'ok' => true,
                'result' => ['id' => 1, 'first_name' => 'Medvion', 'username' => 'MedvionBot'],
            ], 200),
            'api.telegram.org/*/setWebhook' => Http::response(['ok' => true], 200),
            'api.telegram.org/*/getWebhookInfo' => Http::response([
                'ok' => true,
                'result' => [
                    'url' => 'http://localhost/api/telegram/webhook',
                    'pending_update_count' => 0,
                ],
            ], 200),
            'http://localhost/api/telegram/webhook' => Http::response(['ok' => true], 200),
        ]);

        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Pages\TelegramSettings::class)
            ->call('activate')
            ->assertSet('status.token_ok', true)
            ->assertSet('status.ready', true);
    }

    public function test_webhook_secret_from_settings_table(): void
    {
        config(['services.telegram.webhook_secret' => null]);
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_SECRET, 'db-secret-abc');

        $this->postJson('/api/telegram/webhook', [
            'message' => ['chat' => ['id' => '1'], 'message_text' => '/start'],
        ])->assertForbidden();

        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'db-secret-abc')
            ->postJson('/api/telegram/webhook', [
                'message' => ['chat' => ['id' => '1'], 'message_text' => '/start'],
            ])
            ->assertOk();
    }

    // ===== واجهة الطالب — ربط حقيقي + أيقونة تلجرام =====

    public function test_student_page_shows_telegram_svg_not_airplane(): void
    {
        $this->actingAs($this->student)
            ->get('/student/telegram-link')
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertDontSee('✈️');
    }

    public function test_student_page_deep_link_when_bot_configured(): void
    {
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_TOKEN, 'TOK');
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_USERNAME, 'MedvionBot');

        // ويب هوك سليم مسجَّل على نطاق localhost (بيئة الاختبار)
        Http::fake([
            'api.telegram.org/*/getWebhookInfo' => Http::response([
                'ok' => true,
                'result' => [
                    'url' => 'http://localhost/api/telegram/webhook',
                    'pending_update_count' => 0,
                ],
            ], 200),
        ]);

        $code = TelegramLinkCode::generateFor($this->student);

        $this->actingAs($this->student)
            ->get('/student/telegram-link')
            ->assertOk()
            ->assertSee('https://t.me/MedvionBot?start=' . $code->code, false)
            ->assertSee('فتح تيليجرام', false);
    }

    public function test_student_page_shows_not_ready_when_webhook_down(): void
    {
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_TOKEN, 'TOK');
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_USERNAME, 'MedvionBot');

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'no webhook'], 200),
        ]);
        // getWebhookInfo يعيد ok:false عبر fake عام
        Http::fake([
            'api.telegram.org/*/getWebhookInfo' => Http::response([
                'ok' => true,
                'result' => ['url' => '', 'pending_update_count' => 0],
            ], 200),
        ]);

        $this->actingAs($this->student)
            ->get('/student/telegram-link')
            ->assertOk()
            ->assertSee('الربط غير جاهز فنياً', false);
    }

    public function test_student_page_empty_state_when_bot_not_configured(): void
    {
        config(['services.telegram.token' => null]);
        \App\Models\Setting::forget(\App\Services\TelegramService::SETTING_TOKEN);

        $this->actingAs($this->student)
            ->get('/student/telegram-link')
            ->assertOk()
            ->assertSee('البوت غير مُفعَّل بعد', false);
    }

    public function test_generate_code_builds_deep_link(): void
    {
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_TOKEN, 'TOK');
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_USERNAME, 'MedvionBot');

        \Livewire\Livewire::actingAs($this->student)
            ->test(\App\Filament\Student\Pages\TelegramLinkPage::class)
            ->call('generateCode')
            ->assertSet('linkCode', fn ($v) => $v !== null)
            ->assertSet('deepLink', fn ($v) => is_string($v) && str_starts_with($v, 'https://t.me/MedvionBot?start='));
    }

    public function test_generate_code_blocked_when_bot_not_configured(): void
    {
        config(['services.telegram.token' => null]);
        \App\Models\Setting::forget(\App\Services\TelegramService::SETTING_TOKEN);

        \Livewire\Livewire::actingAs($this->student)
            ->test(\App\Filament\Student\Pages\TelegramLinkPage::class)
            ->call('generateCode')
            ->assertSet('linkCode', null);
    }

    // ===== إصلاحات الاستجابة الفعلية للبوت =====

    public function test_webhook_bare_six_digit_code_links_user(): void
    {
        $code = TelegramLinkCode::generateFor($this->student);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => '888000111'],
                'from' => ['username' => 'bare_code_user'],
                'message_text' => $code->code,
            ],
        ])->assertOk();

        $this->assertDatabaseHas('telegram_links', [
            'user_id' => $this->student->id,
            'telegram_chat_id' => '888000111',
        ]);
    }

    public function test_webhook_bare_invalid_code_gets_reply_not_silence(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => '555'],
                'message_text' => '999999',
            ],
        ])->assertOk();

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'sendMessage')
                && str_contains($request['text'], 'الكود غير صالح');
        });
    }

    public function test_webhook_plain_text_gets_helpful_reply(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => '666'],
                'message_text' => 'مرحبا',
            ],
        ])->assertOk();

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'sendMessage')
                && str_contains($request['text'], '/help');
        });
    }

    public function test_webhook_handler_exception_still_returns_200(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        // حساب مرتبط لكن الدورات تفشل برمجياً — لا يُسقط الويب هوك
        TelegramLink::create([
            'user_id' => $this->student->id,
            'telegram_chat_id' => '777888',
            'linked_at' => now(),
        ]);

        // /exams بدون جدول attempts كافٍ — نتحقق أن الاستجابة 200 دائماً
        $response = $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => '777888'],
                'message_text' => '/exams',
            ],
        ]);

        $response->assertOk();
        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_welcome_escapes_html_special_chars_in_user_name(): void
    {
        $this->student->update(['name' => 'أحمد <b>محمود</b> & علي']);
        TelegramLink::create([
            'user_id' => $this->student->id,
            'telegram_chat_id' => '321',
            'linked_at' => now(),
        ]);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/api/telegram/webhook', [
            'message' => [
                'chat' => ['id' => '321'],
                'message_text' => '/start',
            ],
        ])->assertOk();

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), 'sendMessage')) {
                return false;
            }
            $text = $request['text'];
            // الاسم يجب أن يكون مهرّباً — لا وسوم HTML خام من المستخدم
            return ! str_contains($text, '<b>محمود</b>')
                && str_contains($text, '&lt;b&gt;محمود&lt;/b&gt;');
        });
    }

    public function test_escapeHtml_helper(): void
    {
        $service = app(\App\Services\TelegramService::class);
        $this->assertSame(
            'a &amp; b &lt;c&gt; &quot;d&quot;',
            $service->escapeHtml('a & b <c> "d"')
        );
    }

    public function test_self_test_webhook_success(): void
    {
        config(['app.url' => 'https://example.com']);
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_TOKEN, 'TOK');

        Http::fake([
            'https://example.com/api/telegram/webhook' => Http::response(['ok' => true], 200),
        ]);

        $result = app(\App\Services\TelegramService::class)->selfTestWebhook();

        $this->assertTrue($result['ok'], $result['message'] ?? '');
        $this->assertStringContainsString('يستقبل', $result['message']);
    }

    public function test_self_test_webhook_rejects_bad_secret(): void
    {
        config(['app.url' => 'https://example.com']);
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_TOKEN, 'TOK');
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_SECRET, 'sec-1');

        Http::fake([
            'https://example.com/api/telegram/webhook' => Http::response(['ok' => false], 403),
        ]);

        $result = app(\App\Services\TelegramService::class)->selfTestWebhook();

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('403', $result['message']);
    }

    public function test_admin_self_test_button_wires_to_service(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::where('slug', 'admin')->first()->id,
        ]);

        config(['app.url' => 'https://example.com']);
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_TOKEN, 'TOK');

        Http::fake([
            'https://example.com/api/telegram/webhook' => Http::response(['ok' => true], 200),
        ]);

        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Pages\TelegramSettings::class)
            ->call('selfTest');
        // لا يستثنى — فقط نتأكد أن الزر موجود وينادي الخدمة دون خطأ
        $this->assertTrue(true);
    }

    public function test_activate_reports_self_test_result(): void
    {
        config(['app.url' => 'https://example.com']);
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_TOKEN, 'TOK');
        \App\Models\Setting::forget(\App\Services\TelegramService::SETTING_SECRET);

        Http::fake([
            'api.telegram.org/*/getMe' => Http::response([
                'ok' => true,
                'result' => ['id' => 1, 'is_bot' => true, 'first_name' => 'Medvion', 'username' => 'MedvionBot'],
            ], 200),
            'api.telegram.org/*/setWebhook' => Http::response(['ok' => true], 200),
            'api.telegram.org/*/getWebhookInfo' => Http::response([
                'ok' => true,
                'result' => [
                    'url' => 'https://example.com/api/telegram/webhook',
                    'pending_update_count' => 0,
                ],
            ], 200),
            'https://example.com/api/telegram/webhook' => Http::response(['ok' => true], 200),
        ]);

        $result = app(\App\Services\TelegramService::class)->activate();

        $this->assertTrue($result['ok']);
        $this->assertArrayHasKey('self_test', $result);
        $this->assertTrue($result['self_test']['ok']);
    }

    public function test_full_status_includes_pending_and_error_date(): void
    {
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_TOKEN, 'TOK');
        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_USERNAME, 'MedvionBot');

        Http::fake([
            'api.telegram.org/*/getMe' => Http::response([
                'ok' => true,
                'result' => ['id' => 1, 'first_name' => 'Medvion', 'username' => 'MedvionBot'],
            ], 200),
            'api.telegram.org/*/getWebhookInfo' => Http::response([
                'ok' => true,
                'result' => [
                    'url' => 'https://example.com/api/telegram/webhook',
                    'pending_update_count' => 7,
                    'last_error_message' => 'Unauthorized',
                    'last_error_date' => 1700000000,
                ],
            ], 200),
        ]);

        $status = app(\App\Services\TelegramService::class)->fullStatus();

        $this->assertSame(7, $status['webhook']['pending']);
        $this->assertSame(1700000000, $status['webhook']['last_error_date']);
        $this->assertTrue($status['webhook']['has_error']);
    }

    public function test_admin_settings_page_shows_pending_and_self_test_button(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::where('slug', 'admin')->first()->id,
        ]);

        \App\Models\Setting::set(\App\Services\TelegramService::SETTING_TOKEN, 'TOK');

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $html = \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Pages\TelegramSettings::class)
            ->html();

        $this->assertStringContainsString('اختبار الاستقبال', $html);
        $this->assertStringContainsString('رسائل معلّقة', $html);
    }

    public function test_webhook_start_without_code_sends_designed_welcome(): void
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
                && str_contains($request['text'], 'Medvion')
                && str_contains($request['text'], 'لربط حسابك');
        });
    }
}
