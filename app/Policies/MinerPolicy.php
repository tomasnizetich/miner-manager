<?php

namespace App\Policies;

use App\Models\Miner;
use App\Models\User;

class MinerPolicy
{
    /**
     * A user may only change miners they own.
     */
    public function update(User $user, Miner $miner): bool
    {
        return $user->getKey() === $miner->user_id;
    }
}
