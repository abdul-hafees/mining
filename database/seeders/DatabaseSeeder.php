<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $alice = User::factory()->create([
            'name' => 'Alice Demo',
            'email' => 'alice@example.com',
            'password' => 'password',
        ]);

        $alice->miners()->createMany([
            ['name' => 'Antminer S19 #1', 'ip_address' => '192.168.1.21', 'pool_url' => 'stratum+tcp://btc.pool.example.com:3333', 'worker_name' => 'alice.s19a'],
            ['name' => 'Antminer S19 #2', 'ip_address' => '192.168.1.22', 'pool_url' => 'stratum+ssl://btc.pool.example.com:443', 'worker_name' => 'alice.s19b'],
        ]);

        $bob = User::factory()->create([
            'name' => 'Bob Demo',
            'email' => 'bob@example.com',
            'password' => 'password',
        ]);

        $bob->miners()->create([
            'name' => 'Whatsminer M50', 'ip_address' => '10.0.0.15', 'pool_url' => 'stratum+tcp://eu.pool.example.org:3333', 'worker_name' => 'bob.m50',
        ]);
    }
}
