<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Support\Collection;

class NotificationService
{
    public function notifyUser(
        User|int $user,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null
    ): AppNotification {
        $userId = $user instanceof User ? $user->id : $user;

        return AppNotification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'is_read' => false,
        ]);
    }

    public function notifyRole(
        string|array $roles,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null
    ): void {
        $roles = (array) $roles;
        $userIds = User::query()
            ->whereIn('role', $roles)
            ->where('is_active', true)
            ->pluck('id');

        $this->notifyUsers($userIds, $type, $title, $message, $actionUrl);
    }

    public function notifyUsers(
        iterable $userIds,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null
    ): void {
        $now = now();
        $rows = [];
        foreach (collect($userIds)->unique()->filter() as $userId) {
            $rows[] = [
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'action_url' => $actionUrl,
                'is_read' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            AppNotification::insert($rows);
        }
    }
}
