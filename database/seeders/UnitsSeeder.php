<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UnitsSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $units = [
            ['name' => 'Квадратный метр', 'short_name' => 'м²'],
            ['name' => 'Метр', 'short_name' => 'м'],
            ['name' => 'Штука', 'short_name' => 'шт'],
            ['name' => 'Килограмм', 'short_name' => 'кг'],
            ['name' => 'Литр', 'short_name' => 'л'],
            ['name' => 'Погонный метр', 'short_name' => 'п.м'],
        ];

        foreach ($units as $unit) {
            Unit::firstOrCreate(
                ['name' => $unit['name']],
                $unit
            );
        }
    }
}

