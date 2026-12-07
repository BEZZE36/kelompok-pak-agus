<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->user = User::create([
            'name' => 'Subscriber Test',
            'email' => 'subscriber@gmail.com',
            'phone' => '081234567890',
            'password' => Hash::make('Password123!'),
            'status' => User::STATUS_ACTIVE,
        ]);
    }

    /**
     * Newsletter subscription requires login.
     */
    public function test_subscribe_requires_auth(): void
    {
        $this->postJson('/newsletter/subscribe', ['email' => 'guest@example.com'])
            ->assertStatus(401);
    }

    /**
     * Logged-in user can subscribe.
     */
    public function test_user_can_subscribe(): void
    {
        $this->actingAs($this->user)
            ->postJson('/newsletter/subscribe', ['email' => 'subscriber@gmail.com'])
            ->assertStatus(201)
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('newsletter_subscribers', [
            'user_id' => $this->user->id,
            'email' => 'subscriber@gmail.com',
            'is_active' => true,
        ]);
    }

    /**
     * Subscribing twice for the same user is rejected.
     */
    public function test_duplicate_subscription_for_same_user_rejected(): void
    {
        $this->actingAs($this->user)
            ->postJson('/newsletter/subscribe', ['email' => 'subscriber@gmail.com']);

        $this->actingAs($this->user)
            ->postJson('/newsletter/subscribe', ['email' => 'subscriber@gmail.com'])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /**
     * Email already used by another subscription fails validation.
     */
    public function test_email_already_registered_fails_validation(): void
    {
        // User utama sudah subscribe dulu
        $this->actingAs($this->user)
            ->postJson('/newsletter/subscribe', ['email' => 'subscriber@gmail.com']);

        $other = User::create([
            'name' => 'User Lain',
            'email' => 'lain@example.com',
            'phone' => '081234567891',
            'password' => Hash::make('Password123!'),
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($other)
            ->postJson('/newsletter/subscribe', ['email' => 'subscriber@gmail.com'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * Invalid email format is rejected.
     */
    public function test_invalid_email_rejected(): void
    {
        $this->actingAs($this->user)
            ->postJson('/newsletter/subscribe', ['email' => 'bukan-email'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * Newsletter status endpoint: guest sees no subscription.
     */
    public function test_newsletter_status_guest(): void
    {
        $this->getJson('/api/newsletter/status')
            ->assertStatus(200)
            ->assertJsonPath('has_subscription', false)
            ->assertJsonPath('is_active', false);
    }
}
