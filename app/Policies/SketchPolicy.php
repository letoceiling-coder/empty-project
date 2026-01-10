<?php

namespace App\Policies;

use App\Models\Sketch;
use App\Models\User;

class SketchPolicy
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
    public function view(User $user, Sketch $sketch): bool
    {
        // Может видеть только свои чертежи
        return $sketch->user_id === $user->id;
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
    public function update(User $user, Sketch $sketch): bool
    {
        // Может обновлять только свои чертежи
        return $sketch->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Sketch $sketch): bool
    {
        // Может удалять только свои чертежи
        return $sketch->user_id === $user->id;
    }
}

