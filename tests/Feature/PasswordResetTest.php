<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_reset_flow(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'phone' => '0999000002', 'email' => 'reset@example.com', 'password' => 'oldpass1',
            'email_verified_at' => now(),
        ]);
        $token = $user->createToken('mobile')->plainTextToken;
        $generic = $this->postJson('/api/auth/password/forgot', ['email' => 'nobody@example.com'])
            ->assertOk()->assertJsonMissingPath('debug_otp')->json('message');
        Mail::assertNothingSent();

        $this->postJson('/api/auth/password/forgot', ['email' => 'reset@example.com'])
            ->assertOk()->assertJsonMissingPath('debug_otp')->assertJsonPath('message', $generic);
        Mail::assertSent(OtpMail::class, 1);

        $code = $user->fresh()->otp_code;
        $wrong = $code === '000000' ? '111111' : '000000';
        $body = ['email' => 'reset@example.com', 'password' => 'newpass1', 'password_confirmation' => 'newpass1'];

        $this->postJson('/api/auth/password/verify', ['email' => 'reset@example.com', 'code' => $wrong])->assertUnprocessable();
        $this->postJson('/api/auth/password/verify', ['email' => 'reset@example.com', 'code' => $code])->assertOk();
        $this->assertSame(1, $user->fresh()->otp_attempts);

        $this->postJson('/api/auth/password/reset', ['code' => $wrong] + $body)->assertUnprocessable();
        $this->assertSame(2, $user->fresh()->otp_attempts);

        // A reset code cannot be used to get a token from the registration endpoint.
        $this->postJson('/api/auth/otp/verify', ['phone' => '0999000002', 'code' => $code])->assertUnprocessable();

        $this->postJson('/api/auth/password/reset', ['code' => $code] + $body)->assertOk()->assertJsonMissingPath('token');
        $this->assertNull($user->fresh()->otp_code);
        $this->assertSame(0, $user->tokens()->count());

        $this->postJson('/api/auth/login', ['phone' => '0999000002', 'password' => 'oldpass1'])->assertUnauthorized();
        $this->postJson('/api/auth/login', ['phone' => '0999000002', 'password' => 'newpass1'])->assertOk();
    }
}
