<?php

namespace App\Policies;

use App\Models\Chat;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Log;

class ChatPolicy
{
    /**
     * Determine if the user can view the chat.
     * Admins can view all chats, users can only view their own.
     */
    public function view(User $user, Chat $chat): bool
    {
        \Log::info('Policy view', [
        'user_id' => $user->id,
        'role' => $user->role,
        'chat_user_id' => $chat->user_id,
        'is_owner' => $user->id === $chat->user_id,
    ]);

    return $user->role === 'admin' || $user->id === $chat->user_id;
}

    /**
     * Determine if the user can update the chat.
     * Admins can update any chat, users can only update their own.
     */
    public function update(User $user, Chat $chat): bool
    {
        if ($user->role === 'admin') {
            return true;
        }
        
        return $user->id === $chat->user_id;
    }

    /**
     * Determine if the user can delete the chat.
     * Admins can delete any chat, users can only delete their own.
     */
    public function delete(User $user, Chat $chat): bool
    {
        if ($user->role === 'admin') {
            return true;
        }
        
        return $user->id === $chat->user_id;
    }

    /**
     * Determine if the user can create a chat.
     * Both admins and regular users can create chats.
     */
    public function create(User $user): bool
    {
        return true; // Both admins and users can create chats
    }
}