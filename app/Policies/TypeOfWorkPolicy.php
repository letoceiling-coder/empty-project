<?php

namespace App\Policies;

use App\Models\TypeOfWork;
use App\Models\User;

class TypeOfWorkPolicy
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
    public function view(User $user, TypeOfWork $typeOfWork): bool
    {
        return is_null($typeOfWork->user_id) || $typeOfWork->user_id === $user->id;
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
    public function update(User $user, TypeOfWork $typeOfWork): bool
    {
        return $typeOfWork->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, TypeOfWork $typeOfWork): bool
    {
        return $typeOfWork->user_id === $user->id;
    }
}

