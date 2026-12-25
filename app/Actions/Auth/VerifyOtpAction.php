<?php

namespace App\Actions\Auth;

use App\Enums\NotificationType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class VerifyOtpAction
{
    private const MAX_ATTEMPTS = 5;

    public function __invoke(string $phone, string $code): User
    {
        $user = User::where('phone', $phone)->whereNull('email_verified_at')->first();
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

        DB::transaction(function () use ($user) {
            $user->forceFill([
                'email_verified_at' => now(),
                'otp_code' => null,
                'otp_expires_at' => null,
                'otp_attempts' => 0,
            ])->save();
            $user->appNotifications()->create(['type' => NotificationType::Welcome, 'data' => ['name' => $user->name]]);
        });

        return $user;
    }
}
