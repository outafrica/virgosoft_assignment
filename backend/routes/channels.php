<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('user.{id}', function ($user, $id) {
    // For testing, allow access without authentication
    // In production, you should check: return (int) $user->id === (int) $id;
    return true;
});

Broadcast::channel('private-user.{id}', function ($user, $id) {
    // User can only subscribe to their own channel
    return (string) $user->id === (string) $id;
});
