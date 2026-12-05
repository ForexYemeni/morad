<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_loads(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_admin_panel_login_page_loads(): void
    {
        $this->get('/admin/login')->assertOk();
    }

    public function test_instructor_panel_login_page_loads(): void
    {
        $this->get('/instructor/login')->assertOk();
    }

    public function test_student_panel_login_page_loads(): void
    {
        $this->get('/student/login')->assertOk();
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'test@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dashboard_redirects_each_role_to_their_panel(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $cases = [
            ['admin' => 'admin', 'panel' => '/admin'],
            ['instructor' => 'instructor', 'panel' => '/instructor'],
            ['student' => 'student', 'panel' => '/student'],
        ];

        foreach ($cases as $case) {
            $roleSlug = array_key_first($case);
            $panel = $case[$roleSlug];

            $user = \App\Models\User::factory()->create([
                'role_id' => \App\Models\Role::where('slug', $roleSlug)->first()->id,
            ]);

            $this->actingAs($user)
                ->get('/dashboard')
                ->assertRedirect($panel);

            $this->app['auth']->logout();
        }
    }

    // ===== تسجيل الخروج من لوحات Filament → الصفحة الرئيسية /login =====

    public function test_admin_logout_opens_main_login_page(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->first()->id]);

        $response = $this->actingAs($admin)->post('/admin/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_student_panel_logout_opens_main_login_page(): void
    {
        $this->seed(RoleSeeder::class);
        $student = User::factory()->create(['role_id' => Role::where('slug', 'student')->first()->id]);

        $response = $this->actingAs($student)->post('/student/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_instructor_panel_logout_opens_main_login_page(): void
    {
        $this->seed(RoleSeeder::class);
        $instructor = User::factory()->create(['role_id' => Role::where('slug', 'instructor')->first()->id]);

        $response = $this->actingAs($instructor)->post('/instructor/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_guest_logout_opens_main_login_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
}
