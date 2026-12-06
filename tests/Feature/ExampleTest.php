<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * الصفحة الرئيسية العامة تعرض هوية Medvion للزوار.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Medvion');
        $response->assertSee('الدورات');
    }

    public function test_guest_can_browse_public_courses_page(): void
    {
        $this->get('/courses')->assertOk()->assertSee('الدورات التدريبية');
    }

    public function test_guest_can_browse_tracks_page(): void
    {
        $this->get('/tracks')->assertOk()->assertSee('المسارات المهنية');
    }
}
