<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\TeacherProfile;
use App\Models\User;

class TeacherPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [UserRole::ADMIN, UserRole::MANAGER], true);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, TeacherProfile $teacherProfile): bool
    {
        return $user->role === UserRole::ADMIN
            || $user->id === $teacherProfile->user_id
            || ($user->role === UserRole::MANAGER && in_array((int) $teacherProfile->user?->unit_id, $user->accessibleUnitIds(), true));
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return in_array($user->role, [UserRole::ADMIN, UserRole::MANAGER], true);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, TeacherProfile $teacherProfile): bool
    {
        return $this->view($user, $teacherProfile) && in_array($user->role, [UserRole::ADMIN, UserRole::MANAGER], true);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, TeacherProfile $teacherProfile): bool
    {
        return $user->role === UserRole::ADMIN;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, TeacherProfile $teacherProfile): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, TeacherProfile $teacherProfile): bool
    {
        return false;
    }
}
