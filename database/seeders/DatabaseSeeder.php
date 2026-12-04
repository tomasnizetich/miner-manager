<?php

namespace Database\Seeders;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $demo = User::factory()->create([
            'name' => 'Demo User',
            'email' => 'demo@example.com',
        ]); // password: "password"

        Miner::factory()->count(3)->for($demo)->create();
    }
}
