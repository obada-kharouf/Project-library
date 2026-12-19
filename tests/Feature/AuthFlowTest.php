<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_verify_and_login(): void
    {
        Mail::fake();
        $account = [
            'name' => 'Reader', 'phone' => '0999000001', 'email' => 'reader@example.com',
            'password' => 'secret1', 'password_confirmation' => 'secret1',
        ];
        $this->postJson('/api/auth/register', $account)->assertCreated()->assertJsonMissingPath('debug_otp');

        $code = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$code) {
            $code = $mail->code;

            return $mail->hasTo('reader@example.com');
        });

        $login = ['phone' => '0999000001', 'password' => 'secret1'];
        $this->postJson('/api/auth/login', $login)->assertForbidden();
        $this->postJson('/api/auth/login', ['password' => 'wrong'] + $login)->assertUnauthorized();
        $this->postJson('/api/auth/otp/verify', ['phone' => '0999000001', 'code' => $code === '000000' ? '111111' : '000000'])->assertUnprocessable();

        $this->postJson('/api/auth/otp/verify', ['phone' => '0999000001', 'code' => $code])->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'phone', 'email', 'role', 'verified']])
            ->assertJsonPath('user.role', 'reader')->assertJsonPath('user.verified', true);

        $token = $this->postJson('/api/auth/login', $login)->assertOk()->json('token');
        $this->getJson('/api/me', ['Authorization' => 'Bearer '.$token])->assertOk()->assertJsonPath('email', 'reader@example.com');
    }
}
