<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MinerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_add_a_miner_and_it_is_always_owned_by_them(): void
    {
        $user = User::factory()->create();
        $someoneElse = User::factory()->create();

        $this->actingAs($user)->post(route('miners.store'), [
            'name' => 'Antminer S21 #1',
            'ip_address' => '192.168.1.50',
            'pool_url' => 'stratum+tcp://pool.example.com:3333',
            'worker_name' => 'rig01',
            'user_id' => $someoneElse->id, // must be ignored
        ])->assertRedirect(route('miners.index'))->assertSessionHasNoErrors();

        $miner = Miner::sole();
        $this->assertSame($user->id, $miner->user_id);
        $this->assertSame('192.168.1.50', $miner->ip_address);
    }

    public function test_miner_input_is_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('miners.store'), [
            'name' => '',
            'ip_address' => '999.1.1.1',
            'pool_url' => 'http://pool.example.com',
            'worker_name' => 'rig 01; rm -rf /',
        ])->assertSessionHasErrors(['name', 'ip_address', 'pool_url', 'worker_name']);

        $this->assertSame(0, Miner::count());
    }

    public function test_users_only_see_their_own_miners(): void
    {
        $user = User::factory()->create();
        Miner::factory()->for($user)->create(['name' => 'My Rig']);
        Miner::factory()->create(['name' => 'Someone Elses Rig']);

        $this->actingAs($user)->get(route('miners.index'))
            ->assertOk()
            ->assertSee('My Rig')
            ->assertDontSee('Someone Elses Rig');
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('miners.index'))->assertRedirect(route('login'));
    }
}
