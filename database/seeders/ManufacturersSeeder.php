<?php

namespace Database\Seeders;

use App\Models\Manufacturer;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ManufacturersSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $manufacturers = [
            ['name' => 'Производитель 1', 'slug' => 'manufacturer-1', 'description' => 'Описание производителя 1'],
            ['name' => 'Производитель 2', 'slug' => 'manufacturer-2', 'description' => 'Описание производителя 2'],
            ['name' => 'Производитель 3', 'slug' => 'manufacturer-3', 'description' => 'Описание производителя 3'],
        ];

        foreach ($manufacturers as $manufacturer) {
            Manufacturer::firstOrCreate(
                ['slug' => $manufacturer['slug'], 'user_id' => null],
                array_merge($manufacturer, ['user_id' => null, 'active' => true])
            );
        }
    }
}

