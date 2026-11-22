<?php

namespace App\Policies;

use App\Models\Meter;
use App\Models\User;

class MeterPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Meter $meter): bool
    {
        return $meter->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Meter $meter): bool
    {
        return $meter->user_id === $user->id;
    }

    public function delete(User $user, Meter $meter): bool
    {
        return $meter->user_id === $user->id;
    }
}
