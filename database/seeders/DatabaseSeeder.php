<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(Phase1Seeder::class);
        $this->call(Phase2Seeder::class);
        $this->call(Phase3Seeder::class);
        $this->call(Phase6Seeder::class);
        $this->call(Phase7Seeder::class);
    }
}
