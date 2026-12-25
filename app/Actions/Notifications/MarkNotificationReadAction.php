<?php

namespace App\Actions\Notifications;

use App\Models\User;

class MarkNotificationReadAction
{
    public function __invoke(User $user, int $id): void
    {
        $notification = $user->appNotifications()->findOrFail($id);
        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }
    }
}
