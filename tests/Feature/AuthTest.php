<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        User::create([
            'username' => 'admin',
            'name' => 'Administrator CV Prasty Mandiri',
            'email' => 'admin@prastymandiri.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);

        User::create([
            'username' => 'pemilik',
            'name' => 'Dimas Tri Nugroho',
            'email' => 'owner@prastymandiri.com',
            'password' => Hash::make('pemilik123'),
            'role' => 'pemilik',
        ]);
    }

    /**
     * Test login screen can be rendered.
     */
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('CV PRASTY MANDIRI');
        $response->assertSee('Masuk ke Sistem Informasi');
    }

    /**
     * Test admin can login with username.
     */
    public function test_admin_can_login_with_username(): void
    {
        $response = $this->post('/login', [
            'login' => 'admin',
            'password' => 'admin123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
    }

    /**
     * Test admin can login with email.
     */
    public function test_admin_can_login_with_email(): void
    {
        $response = $this->post('/login', [
            'login' => 'admin@prastymandiri.com',
            'password' => 'admin123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
    }

    /**
     * Test pemilik can login with username.
     */
    public function test_pemilik_can_login_with_username(): void
    {
        $response = $this->post('/login', [
            'login' => 'pemilik',
            'password' => 'pemilik123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
    }

    /**
     * Test login fails with invalid password.
     */
    public function test_login_fails_with_invalid_password(): void
    {
        $response = $this->post('/login', [
            'login' => 'admin',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('login');
    }

    /**
     * Test unauthenticated user is redirected from dashboard to login.
     */
    public function test_unauthenticated_user_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    /**
     * Test user can logout.
     */
    public function test_user_can_logout(): void
    {
        $user = User::where('username', 'admin')->first();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }
}
