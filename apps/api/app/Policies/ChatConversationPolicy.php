<?php

namespace App\Policies;

use App\Models\ChatConversation;
use App\Models\User;

class ChatConversationPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->useChat($user);
    }

    public function create(User $user): bool
    {
        return $this->useChat($user);
    }

    public function view(User $user, ChatConversation $conversation): bool
    {
        return $this->useChat($user) && (int) $conversation->user_id === (int) $user->id;
    }

    public function useChat(User $user): bool
    {
        return $user->hasAnyRole(['hod', 'executive', 'hr', 'admin']);
    }
}