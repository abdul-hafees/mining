<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\MinerPoolChange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MinerOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private const ORIGINAL_POOL = 'stratum+tcp://victim-pool.example.com:3333';

    private const ATTACKER_POOL = 'stratum+tcp://attacker-pool.example.com:4444';

    #[Test]
    public function a_user_cannot_change_the_pool_of_another_users_miner(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create(['pool_url' => self::ORIGINAL_POOL]);

        $response = $this->actingAs($attacker)
            ->patch(route('miners.pool.update', $miner), ['pool_url' => self::ATTACKER_POOL]);

        $response->assertNotFound();

        $this->assertSame(self::ORIGINAL_POOL, $miner->fresh()->pool_url);
        $this->assertSame(0, MinerPoolChange::count(), 'A rejected change must not be audited as a change.');
    }

    #[Test]
    public function ownership_is_checked_before_validation_so_invalid_input_does_not_leak_anything(): void
    {
        $miner = Miner::factory()->create(['pool_url' => self::ORIGINAL_POOL]);
        $attacker = User::factory()->create();

        $this->actingAs($attacker)
            ->patch(route('miners.pool.update', $miner), ['pool_url' => 'not-a-url'])
            ->assertNotFound()
            ->assertSessionHasNoErrors();
    }

    #[Test]
    public function a_user_cannot_view_another_users_miner(): void
    {
        $miner = Miner::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('miners.edit', $miner))
            ->assertNotFound();
    }

    #[Test]
    public function another_users_miners_are_not_listed(): void
    {
        $mine = Miner::factory()->for($me = User::factory()->create())->create(['name' => 'my-rig']);
        Miner::factory()->create(['name' => 'someone-elses-rig']);

        $this->actingAs($me)
            ->get(route('miners.index'))
            ->assertOk()
            ->assertSee($mine->name)
            ->assertDontSee('someone-elses-rig');
    }

    #[Test]
    public function the_owner_can_change_the_pool_of_their_own_miner(): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create(['pool_url' => self::ORIGINAL_POOL]);

        $this->actingAs($owner)
            ->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+ssl://new-pool.example.com:443'])
            ->assertRedirect(route('miners.edit', $miner))
            ->assertSessionHasNoErrors();

        $this->assertSame('stratum+ssl://new-pool.example.com:443', $miner->fresh()->pool_url);
    }

    #[Test]
    public function ownership_cannot_be_reassigned_through_the_pool_endpoint(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create();

        $this->actingAs($owner)->patch(route('miners.pool.update', $miner), [
            'pool_url' => 'stratum+tcp://new-pool.example.com:3333',
            'user_id' => $other->id,
            'name' => 'renamed',
        ]);

        $fresh = $miner->fresh();
        $this->assertSame($owner->id, $fresh->user_id);
        $this->assertSame($miner->name, $fresh->name);
    }

    #[Test]
    public function a_new_miner_always_belongs_to_the_logged_in_user(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($me)->post(route('miners.store'), [
            'name' => 'Antminer S21',
            'ip_address' => '10.0.0.15',
            'pool_url' => 'stratum+tcp://pool.example.com:3333',
            'worker_name' => 'rig01',
            'user_id' => $other->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($me->id, Miner::sole()->user_id);
    }

    #[Test]
    public function guests_are_redirected_to_login(): void
    {
        $miner = Miner::factory()->create(['pool_url' => self::ORIGINAL_POOL]);

        $this->patch(route('miners.pool.update', $miner), ['pool_url' => self::ATTACKER_POOL])
            ->assertRedirect(route('login'));

        $this->assertSame(self::ORIGINAL_POOL, $miner->fresh()->pool_url);
    }
}
