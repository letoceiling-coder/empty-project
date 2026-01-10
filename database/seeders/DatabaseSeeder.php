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
        $this->call([
            RoleSeeder::class,
            UnitsSeeder::class,
            KindsSeeder::class,
            GroupsSeeder::class,
            ColorsSeeder::class,
            TexturesSeeder::class,
            ManufacturersSeeder::class,
            RoomsSeeder::class,
        ]);
    }
}
