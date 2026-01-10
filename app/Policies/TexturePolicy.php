<?php

namespace App\Policies;

use App\Models\Texture;
use App\Models\User;

class TexturePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Texture $texture): bool
    {
        return is_null($texture->user_id) || $texture->user_id === $user->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Texture $texture): bool
    {
        return $texture->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Texture $texture): bool
    {
        return $texture->user_id === $user->id;
    }
}

