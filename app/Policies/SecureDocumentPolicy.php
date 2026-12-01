<?php

namespace App\Policies;

use App\Models\SecureDocument;
use App\Models\User;

class SecureDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active;
    }

    public function view(User $user, SecureDocument $document): bool
    {
        return $user->is_active && ($document->user_id === null || (int) $document->user_id === (int) $user->id);
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_active;
    }

    public function update(User $user, SecureDocument $document): bool
    {
        return $this->view($user, $document);
    }

    public function delete(User $user, SecureDocument $document): bool
    {
        return $this->view($user, $document);
    }
}
