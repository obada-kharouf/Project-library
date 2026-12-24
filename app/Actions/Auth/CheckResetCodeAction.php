<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class CheckResetCodeAction
{
    private const MAX_ATTEMPTS = 5;

    /** Checks the reset code of a verified user without consuming it. */
    public function __invoke(string $email, string $code): User
    {
        $user = User::where('email', $email)->whereNotNull('email_verified_at')->first();
        $invalid = ValidationException::withMessages(['code' => __('auth.otp_invalid')]);

        if (! $user || $user->otp_code === null) {
            throw $invalid;
        }
        if ($user->otp_attempts >= self::MAX_ATTEMPTS) {
            throw new TooManyRequestsHttpException(null, __('auth.otp_locked'));
        }
        if ($user->otp_expires_at->isPast()) {
            throw ValidationException::withMessages(['code' => __('auth.otp_expired')]);
        }
        if (! hash_equals($user->otp_code, $code)) {
            $user->increment('otp_attempts');
            throw $invalid;
        }

        return $user;
    }
}
