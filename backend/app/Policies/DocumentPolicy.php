<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->email_verified_at !== null;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, Document $document): Response
    {
        return $this->viewAny($user) && $user->id === $document->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Document $document): Response
    {
        return $this->view($user, $document);
    }

    public function delete(User $user, Document $document): Response
    {
        return $this->view($user, $document);
    }
}
