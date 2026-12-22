<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function delete(User $user, User $record): bool
    {
        return ! $user->is($record) && ! $record->hasDependents();
    }
}
