<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SubscriptionCard;

class SubscriptionCardPolicy
{
    public function view(User $user, SubscriptionCard $card): bool
    {
        return $user->id === $card->user_id || $user->role === 'admin';
    }

    public function update(User $user, SubscriptionCard $card): bool
    {
        return $user->id === $card->user_id || $user->role === 'admin';
    }

    public function delete(User $user, SubscriptionCard $card): bool
    {
        return $user->id === $card->user_id || $user->role === 'admin';
    }
}
