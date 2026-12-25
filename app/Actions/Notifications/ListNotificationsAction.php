<?php

namespace App\Actions\Notifications;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class ListNotificationsAction
{
    public function __invoke(User $user): Collection
    {
        return $user->appNotifications()->latest()->latest('id')->get();
    }
}
