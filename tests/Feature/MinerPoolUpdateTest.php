<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\MinerPoolChange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MinerPoolUpdateTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function every_pool_change_is_written_to_the_audit_log(): void
    {
        $this->travelTo(now()->startOfSecond());

        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create(['pool_url' => 'stratum+tcp://old.example.com:3333']);

        $this->actingAs($owner)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->withHeader('User-Agent', 'FeatureTest/1.0')
            ->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+ssl://new.example.com:443'])
            ->assertSessionHasNoErrors();

        $entry = MinerPoolChange::sole();

        $this->assertSame($miner->id, $entry->miner_id);
        $this->assertSame($owner->id, $entry->user_id);
        $this->assertSame('stratum+tcp://old.example.com:3333', $entry->old_pool_url);
        $this->assertSame('stratum+ssl://new.example.com:443', $entry->new_pool_url);
        $this->assertSame('203.0.113.7', $entry->ip_address);
        $this->assertSame('FeatureTest/1.0', $entry->user_agent);
        $this->assertTrue($entry->changed_at->equalTo(now()));
    }

    #[Test]
    public function consecutive_changes_each_record_the_correct_old_value(): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create(['pool_url' => 'stratum+tcp://a.example.com:1']);

        $this->actingAs($owner);
        $this->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+tcp://b.example.com:2']);
        $this->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+tcp://c.example.com:3']);

        $this->assertSame(
            [
                ['stratum+tcp://a.example.com:1', 'stratum+tcp://b.example.com:2'],
                ['stratum+tcp://b.example.com:2', 'stratum+tcp://c.example.com:3'],
            ],
            MinerPoolChange::orderBy('id')->get()->map(fn ($c) => [$c->old_pool_url, $c->new_pool_url])->all(),
        );
    }

    #[Test]
    public function submitting_the_same_pool_url_does_not_create_an_audit_entry(): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create(['pool_url' => 'stratum+tcp://same.example.com:3333']);

        $this->actingAs($owner)
            ->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+tcp://same.example.com:3333'])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, MinerPoolChange::count());
    }

    #[Test]
    public function audit_entries_cannot_be_modified_or_deleted(): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create();

        $this->actingAs($owner)->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+tcp://x.example.com:1']);
        $entry = MinerPoolChange::sole();

        try {
            $entry->update(['new_pool_url' => 'stratum+tcp://forged.example.com:1']);
            $this->fail('Updating an audit entry should throw.');
        } catch (LogicException) {
        }

        try {
            $entry->delete();
            $this->fail('Deleting an audit entry should throw.');
        } catch (LogicException) {
        }

        $this->assertSame('stratum+tcp://x.example.com:1', $entry->fresh()->new_pool_url);
    }

    #[Test]
    public function the_audit_log_survives_deleting_the_miner(): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create();

        $this->actingAs($owner)->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+tcp://x.example.com:1']);
        $miner->delete();

        $this->assertNull(MinerPoolChange::sole()->miner_id);
    }

    #[Test]
    #[DataProvider('invalidPoolUrls')]
    public function invalid_pool_urls_are_rejected(string $poolUrl): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create(['pool_url' => 'stratum+tcp://pool.example.com:3333']);

        $this->actingAs($owner)
            ->patch(route('miners.pool.update', $miner), ['pool_url' => $poolUrl])
            ->assertSessionHasErrors('pool_url');

        $this->assertSame('stratum+tcp://pool.example.com:3333', $miner->fresh()->pool_url);
        $this->assertSame(0, MinerPoolChange::count());
    }

    public static function invalidPoolUrls(): array
    {
        return [
            'empty' => [''],
            'http scheme' => ['http://pool.example.com:3333'],
            'https scheme' => ['https://pool.example.com:3333'],
            'plain stratum' => ['stratum://pool.example.com:3333'],
            'uppercase scheme' => ['STRATUM+TCP://pool.example.com:3333'],
            'scheme not at start' => ['xstratum+tcp://pool.example.com:3333'],
            'missing port' => ['stratum+tcp://pool.example.com'],
            'port zero' => ['stratum+tcp://pool.example.com:0'],
            'port too high' => ['stratum+tcp://pool.example.com:70000'],
            'missing host' => ['stratum+tcp://:3333'],
            'credentials' => ['stratum+tcp://user:pass@pool.example.com:3333'],
            'query string' => ['stratum+tcp://pool.example.com:3333?x=1'],
            'fragment' => ['stratum+tcp://pool.example.com:3333#x'],
            'path' => ['stratum+tcp://pool.example.com:3333/evil'],
            'whitespace' => ['stratum+tcp://pool.example.com :3333'],
            'newline injection' => ["stratum+tcp://pool.example.com:3333\nX-Injected: 1"],
            'invalid hostname' => ['stratum+tcp://-bad-.example.com:3333'],
            'invalid ipv4' => ['stratum+tcp://999.1.1.1:3333'],
            'javascript' => ['javascript:alert(1)'],
            'too long' => ['stratum+tcp://'.str_repeat('a', 250).'.com:3333'],
        ];
    }

    #[Test]
    #[DataProvider('validPoolUrls')]
    public function valid_pool_urls_are_accepted(string $poolUrl): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->patch(route('miners.pool.update', $miner), ['pool_url' => $poolUrl])
            ->assertSessionHasNoErrors();

        $this->assertSame($poolUrl, $miner->fresh()->pool_url);
    }

    public static function validPoolUrls(): array
    {
        return [
            'tcp hostname' => ['stratum+tcp://btc.f2pool.com:1314'],
            'ssl hostname' => ['stratum+ssl://eu.stratum.example.org:443'],
            'ipv4' => ['stratum+tcp://192.168.1.10:3333'],
            'ipv6' => ['stratum+tcp://[2001:db8::1]:3333'],
            'trailing slash' => ['stratum+tcp://pool.example.com:3333/'],
        ];
    }

    #[Test]
    public function the_pool_update_endpoint_is_rate_limited(): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create();

        $this->actingAs($owner);

        for ($i = 1; $i <= 5; $i++) {
            $this->patch(route('miners.pool.update', $miner), ['pool_url' => "stratum+tcp://pool{$i}.example.com:3333"])
                ->assertRedirect();
        }

        $this->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+tcp://pool6.example.com:3333'])
            ->assertTooManyRequests();

        $this->assertSame('stratum+tcp://pool5.example.com:3333', $miner->fresh()->pool_url);
        $this->assertSame(5, MinerPoolChange::count());
    }

    #[Test]
    public function a_miner_can_be_created_with_valid_data(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)->post(route('miners.store'), [
            'name' => 'Antminer S21',
            'ip_address' => '10.0.0.15',
            'pool_url' => 'stratum+tcp://pool.example.com:3333',
            'worker_name' => 'rig01',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('miners', [
            'user_id' => $owner->id,
            'name' => 'Antminer S21',
            'ip_address' => '10.0.0.15',
            'pool_url' => 'stratum+tcp://pool.example.com:3333',
            'worker_name' => 'rig01',
        ]);
    }

    #[Test]
    public function creating_a_miner_validates_every_field(): void
    {
        $this->actingAs(User::factory()->create())->post(route('miners.store'), [
            'name' => '',
            'ip_address' => '300.1.1.1',
            'pool_url' => 'http://pool.example.com',
            'worker_name' => 'rig 01; rm -rf',
        ])->assertSessionHasErrors(['name', 'ip_address', 'pool_url', 'worker_name']);

        $this->assertSame(0, Miner::count());
    }
}
