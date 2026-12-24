<?php

namespace App\Actions\Auth;

use Illuminate\Support\Facades\DB;

class ResetPasswordAction
{
    public function __construct(private CheckResetCodeAction $checkCode) {}

    public function __invoke(string $email, string $code, string $password): void
    {
        // Outside the transaction on purpose: a failed attempt must stay counted.
        $user = ($this->checkCode)($email, $code);

        DB::transaction(function () use ($user, $password) {
            $user->forceFill([
                'password' => $password,
                'otp_code' => null,
                'otp_expires_at' => null,
                'otp_attempts' => 0,
            ])->save();
            $user->tokens()->delete();
        });
    }
}
