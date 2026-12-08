<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\CountryProfile;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee(config('branding.name'));
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $response = $this->post('/login', [
            'email' => CountryProfile::demoEmail('owner'),
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));
    }

    public function test_users_can_quick_login_via_demo_persona(): void
    {
        $managerEmail = CountryProfile::demoEmail('manager');
        $response = $this->post('/quick-login', [
            'email' => $managerEmail,
        ]);

        $this->assertAuthenticated();
        $this->assertEquals($managerEmail, auth()->user()->email);
        $response->assertRedirect(route('dashboard'));
    }

    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }
}
