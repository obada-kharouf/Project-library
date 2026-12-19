<?php

namespace App\Actions\Auth;

use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class ResendOtpAction
{
    private const WAIT_SECONDS = 45;

    /** Returns the new code, or null when there is nothing to resend (unknown or already verified phone). */
    public function __invoke(string $phone): ?string
    {
        $user = User::where('phone', $phone)->whereNull('email_verified_at')->first();
        if (! $user) {
            return null;
        }

        $allowedAt = $user->otp_sent_at?->copy()->addSeconds(self::WAIT_SECONDS);
        if ($allowedAt?->isFuture()) {
            $seconds = max(1, (int) ceil(now()->diffInSeconds($allowedAt)));
            throw new TooManyRequestsHttpException($seconds, __('auth.otp_wait', ['seconds' => $seconds]));
        }

        $code = $user->issueOtp();
        Mail::to($user)->send(new OtpMail($code));

        return $code;
    }
}
