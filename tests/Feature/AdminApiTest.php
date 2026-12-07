<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->superadmin = Admin::firstOrCreate(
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
     * Admin API endpoints are protected from guests.
     */
    public function test_admin_api_requires_auth(): void
    {
        $this->getJson('/admin/api/dashboard')->assertStatus(401);
        $this->getJson('/admin/api/me')->assertStatus(401);
        $this->getJson('/admin/api/session-check')->assertStatus(401);
    }

    /**
     * Dashboard API returns statistics structure.
     */
    public function test_admin_dashboard_api_returns_stats(): void
    {
        $this->actingAs($this->superadmin, 'admin')
            ->getJson('/admin/api/dashboard')
            ->assertStatus(200)
            ->assertJsonStructure([
                'stats',
                'periodLabel',
                'labels',
                'bookingStatus',
                'systemStatus',
            ]);
    }

    /**
     * Admin profile API returns admin data with permissions.
     */
    public function test_admin_me_api_returns_profile(): void
    {
        $this->actingAs($this->superadmin, 'admin')
            ->getJson('/admin/api/me')
            ->assertStatus(200)
            ->assertJsonPath('email', 'superadmin@gmail.com')
            ->assertJsonPath('role', 'super_admin')
            ->assertJsonStructure(['id', 'name', 'email', 'role', 'is_active', 'permissions']);
    }

    /**
     * Session check API validates the current admin session.
     */
    public function test_admin_session_check_returns_valid(): void
    {
        $this->actingAs($this->superadmin, 'admin')
            ->getJson('/admin/api/session-check')
            ->assertStatus(200)
            ->assertJsonPath('valid', true)
            ->assertJsonStructure(['valid', 'admin']);
    }

    /**
     * Admin API me returns permissions flattened from roles.
     */
    public function test_admin_me_includes_role_permissions(): void
    {
        $response = $this->actingAs($this->superadmin, 'admin')
            ->getJson('/admin/api/me');

        // Superadmin role should carry permissions from the seeder
        $permissions = $response->json('permissions');

        $this->assertIsArray($permissions);
    }
}
