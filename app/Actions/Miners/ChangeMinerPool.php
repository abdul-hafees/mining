<?php

namespace App\Actions\Miners;

use App\Models\Miner;
use App\Models\MinerPoolChange;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChangeMinerPool
{
    public function handle(Miner $miner, User $actor, string $newPoolUrl, string $ipAddress, ?string $userAgent): ?MinerPoolChange
    {
        return DB::transaction(function () use ($miner, $actor, $newPoolUrl, $ipAddress, $userAgent) {
            $locked = Miner::query()->lockForUpdate()->findOrFail($miner->id);

            $oldPoolUrl = $locked->pool_url;

            if ($oldPoolUrl === $newPoolUrl) {
                return null;
            }

            $locked->update(['pool_url' => $newPoolUrl]);

            $miner->setRawAttributes($locked->getAttributes(), true);

            return MinerPoolChange::create([
                'miner_id' => $locked->id,
                'user_id' => $actor->id,
                'old_pool_url' => $oldPoolUrl,
                'new_pool_url' => $newPoolUrl,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent === null ? null : Str::limit($userAgent, 509),
                'changed_at' => now(),
            ]);
        });
    }
}
