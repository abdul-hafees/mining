<?php

namespace App\Policies;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MinerPolicy
{
    public function view(User $user, Miner $miner): Response
    {
        return $this->owns($user, $miner);
    }

    public function update(User $user, Miner $miner): Response
    {
        return $this->owns($user, $miner);
    }

    private function owns(User $user, Miner $miner): Response
    {
        return $user->id === $miner->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
