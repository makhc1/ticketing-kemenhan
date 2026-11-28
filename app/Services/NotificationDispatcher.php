<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Support\Collection;

class NotificationDispatcher
{
    /**
     * @param  iterable<User>  $recipients
     */
    public function send(iterable $recipients, string $eventKey, string $title, string $body, ?string $actionUrl = null): void
    {
        $users = $recipients instanceof Collection ? $recipients : collect($recipients);

        foreach ($users->unique('id') as $user) {
            if (! $user instanceof User) {
                continue;
            }

            $pref = NotificationPreference::query()
                ->where('user_id', $user->id)
                ->where('event_key', $eventKey)
                ->first();

            if ($pref && ! $pref->via_inapp) {
                continue;
            }

            AppNotification::create([
                'user_id' => $user->id,
                'event_key' => $eventKey,
                'title' => $title,
                'body' => $body,
                'action_url' => $actionUrl,
            ]);
        }
    }
}
