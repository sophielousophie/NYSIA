<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin() && $actor->is_active && $actor->email_verified_at !== null;
    }

    public function view(User $actor, User $target): bool
    {
        return $this->viewAny($actor);
    }

    public function update(User $actor, User $target): bool
    {
        return $this->viewAny($actor) && $actor->id !== $target->id && ! $target->isAdmin();
    }

    public function delete(User $actor, User $target): bool
    {
        return $this->update($actor, $target);
    }
}
