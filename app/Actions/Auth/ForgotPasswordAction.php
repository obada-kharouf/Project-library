<?php

namespace App\Actions\Auth;

use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class ForgotPasswordAction
{
    private const WAIT_SECONDS = 45;

    /** Sends a reset code to a verified user. Returns nothing so the caller cannot leak whether it was sent. */
    public function __invoke(string $email): void
    {
        $user = User::where('email', $email)->whereNotNull('email_verified_at')->first();
        if (! $user || $user->otp_sent_at?->copy()->addSeconds(self::WAIT_SECONDS)->isFuture()) {
            return;
        }

        Mail::to($user)->send(new OtpMail($user->issueOtp()));
    }
}
