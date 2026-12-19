<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LoginAction
{
    public function __invoke(string $phone, string $password): User
    {
        $user = User::where('phone', $phone)->first();
        if (! $user || ! Hash::check($password, $user->password)) {
            throw new HttpException(401, __('auth.failed'));
        }
        if ($user->email_verified_at === null) {
            throw new AccessDeniedHttpException(__('auth.unverified'));
        }

        return $user;
    }
}
