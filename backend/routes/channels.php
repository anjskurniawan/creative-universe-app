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

// Private events contain no message body; the API rechecks access before returning data.
Broadcast::channel('conversation.{conversation}', function ($user, $conversation) {
    return \Illuminate\Support\Facades\DB::table('conversation_members')
        ->where('conversation_id', $conversation)->where('user_id', $user->id)->whereNull('left_at')->exists();
});

Broadcast::channel('notifications.{id}', fn ($user, $id) => (int) $user->id === (int) $id);
