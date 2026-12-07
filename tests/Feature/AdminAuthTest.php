<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Seed superadmin (admins table) + roles for the admin panel.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        Admin::firstOrCreate(
            ['email' => 'superadmin@gmail.com'],
            [
                'name' => 'Superadmin',
                'username' => 'superadmin',
                'password' => Hash::make('Password123'),
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );
    }

    /**
     * Admin root redirects guests to the admin login page.
     */
    public function test_admin_root_redirects_guest_to_login(): void
    {
        $this->get('/admin')
            ->assertStatus(302)
            ->assertRedirect(route('admin.login'));
    }

    /**
     * Superadmin can log in to the admin panel.
     */
    public function test_superadmin_can_login(): void
    {
        $this->postJson('/admin/login', [
            'email' => 'superadmin@gmail.com',
            'password' => 'Password123',
        ])->assertStatus(200)
          ->assertJsonPath('success', true)
          ->assertJsonPath('redirect', '/admin/dashboard');

        $this->assertAuthenticated('admin');
    }

    /**
     * Inactive admin is blocked from logging in.
     */
    public function test_inactive_admin_cannot_login(): void
    {
        Admin::create([
            'name' => 'Blocked Admin',
            'email' => 'blocked@gmail.com',
            'username' => 'blockedadmin',
            'password' => Hash::make('Password123'),
            'role' => 'admin',
            'is_active' => false,
        ]);

        $this->postJson('/admin/login', [
            'email' => 'blocked@gmail.com',
            'password' => 'Password123',
        ])->assertStatus(403)
          ->assertJsonPath('success', false);

        $this->assertGuest('admin');
    }

    /**
     * Wrong admin credentials return 401.
     */
    public function test_admin_login_fails_with_wrong_password(): void
    {
        $this->postJson('/admin/login', [
            'email' => 'superadmin@gmail.com',
            'password' => 'WrongPassword',
        ])->assertStatus(401)
          ->assertJsonPath('success', false);

        $this->assertGuest('admin');
    }

    /**
     * Authenticated superadmin can access the dashboard page.
     */
    public function test_admin_dashboard_requires_auth(): void
    {
        $admin = Admin::where('email', 'superadmin@gmail.com')->first();

        // Guest → redirected to login
        $this->getJson('/admin/dashboard')->assertStatus(401);

        // Authenticated → app shell rendered
        $this->actingAs($admin, 'admin');

        $this->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertViewIs('app');
    }

    /**
     * Authenticated admin logout works.
     */
    public function test_admin_can_logout(): void
    {
        $admin = Admin::where('email', 'superadmin@gmail.com')->first();

        $this->actingAs($admin, 'admin');

        $this->postJson('/admin/logout')
            ->assertStatus(200)
            ->assertJsonPath('success', true);
    }
}
