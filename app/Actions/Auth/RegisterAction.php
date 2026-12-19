<?php

namespace App\Actions\Auth;

use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class RegisterAction
{
    /** @param array{name: string, phone: string, email: string, password: string} $data */
    public function __invoke(array $data): User
    {
        $user = DB::transaction(function () use ($data) {
            User::whereNull('email_verified_at')
                ->where(fn ($q) => $q->where('phone', $data['phone'])->orWhere('email', $data['email']))
                ->delete();

            return User::create($data);
        });
        Mail::to($user)->send(new OtpMail($user->issueOtp()));

        return $user;
    }
}
