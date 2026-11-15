<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});


// Restricted to staff authorized for the requested organization.
Broadcast::channel('organizations.{organizationId}.conversations', function ($user, $organizationId) {
    if ($user->isAdmin()) {
        return true;
    }

    return $user->organizations()->whereKey((int) $organizationId)->exists()
        || (int) $user->organization_id === (int) $organizationId;
});

// Global inbox broadcasts are restricted to platform administrators.
Broadcast::channel('admin.all-conversations', fn ($user) => $user->isAdmin());

Broadcast::channel('organizations.{organizationId}.analytics', function ($user, $organizationId) {
    return $user->isAdmin()
        || $user->organizations()->whereKey((int) $organizationId)->exists()
        || (int) $user->organization_id === (int) $organizationId;
});

Broadcast::channel('admin.analytics', fn ($user) => $user->isAdmin());
