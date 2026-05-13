<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class NotificationService
{
    public function createForUser(User $user, array $attributes): ?Notification
    {
        if (!$user->exists) {
            return null;
        }

        return Notification::create([
            'user_id' => $user->id,
            'created_by' => $attributes['created_by'] ?? null,
            'type' => $attributes['type'] ?? 'general',
            'title' => $attributes['title'],
            'message' => $attributes['message'],
            'action_url' => $attributes['action_url'] ?? null,
            'data' => $attributes['data'] ?? null,
            'is_read' => false,
            'read_at' => null,
        ]);
    }

    public function notifyUsers(iterable $users, array $attributes): Collection
    {
        $notifications = Collection::make();

        foreach ($users as $user) {
            if (!$user instanceof User) {
                continue;
            }

            $notification = $this->createForUser($user, $attributes);

            if ($notification) {
                $notifications->push($notification);
            }
        }

        return $notifications;
    }

    public function notifyMasterAdmins(array $attributes): Collection
    {
        return $this->notifyUsers(
            User::query()->where('role', 'master_admin')->get(),
            $attributes
        );
    }
}
