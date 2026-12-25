<?php

namespace App\Actions\Notifications;

use App\Models\User;

class MarkAllNotificationsReadAction
{
    public function __invoke(User $user): void
    {
        $user->appNotifications()->whereNull('read_at')->update(['read_at' => now()]);
    }
}
