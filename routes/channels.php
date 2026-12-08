<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

Broadcast::channel('notifications.global', function ($user) {
    return $user !== null && (bool) $user->is_active;
});

Broadcast::channel('notifications.role.{role}', function ($user, string $role) {
    return $user !== null && (bool) $user->is_active && $user->role === $role;
});

Broadcast::channel('notifications.user.{userId}', function ($user, int $userId) {
    return $user !== null && (bool) $user->is_active && (int) $user->id === (int) $userId;
});
