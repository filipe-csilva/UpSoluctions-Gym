<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\User;

class PlanPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [UserRole::ADMIN, UserRole::MANAGER], true);
    }

    /**
     * Managers see the plans shared by every unit and the plans of their own units.
     */
    public function view(User $user, Plan $plan): bool
    {
        return $user->role === UserRole::ADMIN
            || ($user->role === UserRole::MANAGER && ($plan->unit_id === null || $this->controlsUnit($user, (int) $plan->unit_id)));
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Plans shared by every unit are changed only by the administrator.
     */
    public function update(User $user, Plan $plan): bool
    {
        return $user->role === UserRole::ADMIN
            || ($user->role === UserRole::MANAGER && $plan->unit_id !== null && $this->controlsUnit($user, (int) $plan->unit_id));
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Plan $plan): bool
    {
        return $this->update($user, $plan);
    }

    /**
     * Determine whether the user can link a plan to the given unit, where null shares it with every unit.
     */
    public function assignUnit(User $user, ?int $unitId): bool
    {
        return $user->role === UserRole::ADMIN
            || ($user->role === UserRole::MANAGER && $unitId !== null && $this->controlsUnit($user, $unitId));
    }

    private function controlsUnit(User $user, int $unitId): bool
    {
        return in_array($unitId, $user->accessibleUnitIds(), true);
    }
}
