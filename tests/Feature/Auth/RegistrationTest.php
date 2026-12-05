<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'student',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_assigns_student_role_automatically(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->post('/register', [
            'name' => 'طالب جديد',
            'email' => 'new-student@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'student',
        ]);

        $user = \App\Models\User::where('email', 'new-student@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('student', $user->role?->slug, 'التسجيل الذاتي يجب أن يُنشئ طالباً');
        $this->assertTrue($user->is_active);
    }

    public function test_instructor_can_self_register(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->post('/register', [
            'name' => 'مدرب جديد',
            'email' => 'new-instructor@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'instructor',
        ]);

        $user = \App\Models\User::where('email', 'new-instructor@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('instructor', $user->role?->slug, 'يجب أن يُنشئ مدرباً');
    }

    public function test_cannot_register_as_admin(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $response = $this->post('/register', [
            'name' => 'مدير مزور',
            'email' => 'fake-admin@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ]);

        $response->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'fake-admin@example.com']);
    }
}
