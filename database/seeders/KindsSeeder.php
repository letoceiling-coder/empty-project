<?php

namespace Database\Seeders;

use App\Models\Kind;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class KindsSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kinds = [
            ['name' => 'Работы', 'meaning' => 0],
            ['name' => 'Материалы', 'meaning' => 1],
            ['name' => 'Работы производства', 'meaning' => 2],
        ];

        foreach ($kinds as $kind) {
            Kind::firstOrCreate(
                ['name' => $kind['name']],
                $kind
            );
        }
    }
}

