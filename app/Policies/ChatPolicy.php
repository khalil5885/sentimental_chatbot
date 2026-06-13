<?php

namespace App\Policies;

use App\Models\Chat;
use App\Models\User;

class ChatPolicy
{
    public function view(User $user, Chat $chat): bool
    {
        return $user->id === $chat->user_id || $user->role === 'admin';
    }

    public function delete(User $user, Chat $chat): bool
    {
        return $user->id === $chat->user_id || $user->role === 'admin';
    }
}