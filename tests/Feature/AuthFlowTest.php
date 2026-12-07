<?php

namespace Tests\Feature;

use App\Models\Otp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Full registration flow: send OTP → verify OTP → user created & logged in.
     */
    public function test_registration_flow_with_otp(): void
    {
        Mail::fake();

        // Step 1: send OTP
        $this->postJson('/register/send-otp', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertStatus(200)
          ->assertJsonPath('success', true);

        Mail::assertSent(\App\Mail\OtpMail::class);

        $this->assertDatabaseHas('otps', [
            'email' => 'budi@example.com',
            'type' => Otp::TYPE_REGISTER,
        ]);

        // Step 2: verify OTP with the generated code
        $otp = Otp::where('email', 'budi@example.com')
            ->where('type', Otp::TYPE_REGISTER)
            ->latest()
            ->first();

        $this->postJson('/register/verify-otp', [
            'email' => 'budi@example.com',
            'otp' => $otp->otp_code,
        ])->assertStatus(200)
          ->assertJsonPath('success', true);

        $this->assertDatabaseHas('users', [
            'email' => 'budi@example.com',
        ]);
    }

    /**
     * Registration rejects duplicate email with validation error.
     */
    public function test_registration_rejects_duplicate_email(): void
    {
        User::create([
            'name' => 'Existing User',
            'email' => 'existing@example.com',
            'phone' => '081999999999',
            'password' => \Illuminate\Support\Facades\Hash::make('Password123!'),
            'status' => User::STATUS_ACTIVE,
        ]);

        Mail::fake();

        $this->postJson('/register/send-otp', [
            'name' => 'Budi Santoso',
            'email' => 'existing@example.com',
            'phone' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['email']);
    }

    /**
     * Wrong OTP is rejected.
     */
    public function test_wrong_otp_is_rejected(): void
    {
        Mail::fake();

        $this->postJson('/register/send-otp', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertStatus(200);

        $this->postJson('/register/verify-otp', [
            'email' => 'budi@example.com',
            'otp' => '000000',
        ])->assertStatus(422)
          ->assertJsonPath('success', false);

        $this->assertDatabaseMissing('users', [
            'email' => 'budi@example.com',
        ]);
    }

    /**
     * User can log in with valid credentials.
     */
    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::create([
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'phone' => '081234567891',
            'password' => \Illuminate\Support\Facades\Hash::make('Password123!'),
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->postJson('/login', [
            'email' => 'siti@example.com',
            'password' => 'Password123!',
        ])->assertStatus(200)
          ->assertJsonPath('success', true);

        $this->assertAuthenticatedAs($user);
    }

    /**
     * Login with wrong password returns 401 and stays guest.
     */
    public function test_user_login_fails_with_wrong_password(): void
    {
        User::create([
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'phone' => '081234567891',
            'password' => \Illuminate\Support\Facades\Hash::make('Password123!'),
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->postJson('/login', [
            'email' => 'siti@example.com',
            'password' => 'WrongPassword!',
        ])->assertStatus(401)
          ->assertJsonPath('success', false);

        $this->assertGuest();
    }

    /**
     * Authenticated user can log out.
     */
    public function test_user_can_logout(): void
    {
        $user = User::create([
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'phone' => '081234567891',
            'password' => \Illuminate\Support\Facades\Hash::make('Password123!'),
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($user);

        $this->postJson('/logout')->assertStatus(200);

        $this->assertGuest();
    }
}
