<?php

namespace App\Observers;

use App\Models\User;

class UserObserver
{
    public function saving(User $user): void
    {
        $user->name = trim((string) $user->name);
        $user->email = mb_strtolower(trim((string) $user->email));
        $user->username = filled($user->username) ? mb_strtolower(trim((string) $user->username)) : null;
    }
}
