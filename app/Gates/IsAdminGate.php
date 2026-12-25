<?php

namespace App\Gates;

use App\Models\User;

class IsAdminGate
{
    public function __invoke(User $user): bool
    {
        return $user->id === 1;
    }
}
