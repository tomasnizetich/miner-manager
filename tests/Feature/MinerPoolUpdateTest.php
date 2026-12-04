<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\PoolChangeLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MinerPoolUpdateTest extends TestCase
{
    use RefreshDatabase;

    private const OLD_POOL = 'stratum+tcp://eu1.pool.example.com:3333';

    private const NEW_POOL = 'stratum+ssl://us1.pool.example.com:4444';

    public function test_a_user_cannot_change_the_pool_of_another_users_miner(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create(['pool_url' => self::OLD_POOL]);

        $this->actingAs($attacker)
            ->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+tcp://attacker-pool.example.com:3333'])
            ->assertForbidden();

        $this->assertSame(self::OLD_POOL, $miner->fresh()->pool_url);
        $this->assertSame(0, PoolChangeLog::count());
    }

    public function test_guests_cannot_change_a_pool(): void
    {
        $miner = Miner::factory()->create(['pool_url' => self::OLD_POOL]);

        $this->patch(route('miners.pool.update', $miner), ['pool_url' => self::NEW_POOL])
            ->assertRedirect(route('login'));

        $this->assertSame(self::OLD_POOL, $miner->fresh()->pool_url);
    }

    public function test_the_owner_can_change_the_pool_and_the_change_is_audited(): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create(['pool_url' => self::OLD_POOL]);

        $this->actingAs($owner)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->patch(route('miners.pool.update', $miner), ['pool_url' => self::NEW_POOL])
            ->assertRedirect(route('miners.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(self::NEW_POOL, $miner->fresh()->pool_url);

        $this->assertDatabaseHas('pool_change_logs', [
            'user_id' => $owner->id,
            'miner_id' => $miner->id,
            'old_pool_url' => self::OLD_POOL,
            'new_pool_url' => self::NEW_POOL,
            'ip_address' => '203.0.113.7',
        ]);
        $this->assertNotNull(PoolChangeLog::first()->created_at);
    }

    public function test_only_the_pool_url_can_be_changed_through_this_endpoint(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create(['worker_name' => 'rig01']);

        $this->actingAs($owner)->patch(route('miners.pool.update', $miner), [
            'pool_url' => self::NEW_POOL,
            'worker_name' => 'hijacked',
            'user_id' => $other->id,
        ]);

        $miner->refresh();
        $this->assertSame('rig01', $miner->worker_name);
        $this->assertSame($owner->id, $miner->user_id);
    }

    #[DataProvider('invalidPoolUrls')]
    public function test_invalid_pool_urls_are_rejected(string $url): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create(['pool_url' => self::OLD_POOL]);

        $this->actingAs($owner)
            ->patch(route('miners.pool.update', $miner), ['pool_url' => $url])
            ->assertSessionHasErrors('pool_url');

        $this->assertSame(self::OLD_POOL, $miner->fresh()->pool_url);
        $this->assertSame(0, PoolChangeLog::count());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidPoolUrls(): array
    {
        return [
            'http scheme' => ['http://pool.example.com:3333'],
            'missing port' => ['stratum+tcp://pool.example.com'],
            'unknown stratum flavour' => ['stratum+udp://pool.example.com:3333'],
            'javascript' => ['javascript:alert(1)'],
            'credentials in url' => ['stratum+tcp://user:pass@pool.example.com:3333'],
            'path and query' => ['stratum+tcp://pool.example.com:3333/x?y=1'],
            'inner whitespace' => ['stratum+tcp://pool.example.com :3333'],
            'tab inside' => ["stratum+tcp://pool.example.com:\t3333"],
            'empty' => [''],
        ];
    }

    public function test_surrounding_whitespace_is_trimmed_before_validation(): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create(['pool_url' => self::OLD_POOL]);

        // Laravel's TrimStrings middleware strips it, so the clean value is stored.
        $this->actingAs($owner)
            ->patch(route('miners.pool.update', $miner), ['pool_url' => '  '.self::NEW_POOL.'  '])
            ->assertSessionHasNoErrors();

        $this->assertSame(self::NEW_POOL, $miner->fresh()->pool_url);
    }

    public function test_the_pool_endpoint_is_rate_limited(): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create();

        for ($i = 1; $i <= 5; $i++) {
            $this->actingAs($owner)
                ->patch(route('miners.pool.update', $miner), ['pool_url' => "stratum+tcp://pool{$i}.example.com:3333"])
                ->assertRedirect();
        }

        $this->actingAs($owner)
            ->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+tcp://pool6.example.com:3333'])
            ->assertStatus(429);

        $this->assertSame('stratum+tcp://pool5.example.com:3333', $miner->fresh()->pool_url);
        $this->assertSame(5, PoolChangeLog::count());
    }

    public function test_audit_log_entries_are_immutable(): void
    {
        $owner = User::factory()->create();
        $miner = Miner::factory()->for($owner)->create();

        $this->actingAs($owner)->patch(route('miners.pool.update', $miner), ['pool_url' => self::NEW_POOL]);

        $this->expectException(\LogicException::class);
        PoolChangeLog::first()->update(['new_pool_url' => 'stratum+tcp://forged.example.com:1']);
    }
}
