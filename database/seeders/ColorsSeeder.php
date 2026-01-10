<?php

namespace Database\Seeders;

use App\Models\Color;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ColorsSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $colors = [
            ['name' => 'Белый', 'hex' => '#FFFFFF', 'rgb' => '255,255,255', 'order' => 1],
            ['name' => 'Черный', 'hex' => '#000000', 'rgb' => '0,0,0', 'order' => 2],
            ['name' => 'Серый', 'hex' => '#808080', 'rgb' => '128,128,128', 'order' => 3],
            ['name' => 'Бежевый', 'hex' => '#F5F5DC', 'rgb' => '245,245,220', 'order' => 4],
            ['name' => 'Кремовый', 'hex' => '#FFFDD0', 'rgb' => '255,253,208', 'order' => 5],
            ['name' => 'Слоновая кость', 'hex' => '#FFFFF0', 'rgb' => '255,255,240', 'order' => 6],
        ];

        foreach ($colors as $color) {
            Color::firstOrCreate(
                ['hex' => $color['hex'], 'user_id' => null],
                array_merge($color, ['user_id' => null, 'active' => true])
            );
        }
    }
}

