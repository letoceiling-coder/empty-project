<?php

namespace Database\Seeders;

use App\Models\Texture;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TexturesSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $textures = [
            ['title' => 'Матовый', 'slug' => 'matovyy', 'description' => 'Матовое покрытие', 'order' => 1],
            ['title' => 'Глянцевый', 'slug' => 'glyantsevyy', 'description' => 'Глянцевое покрытие', 'order' => 2],
            ['title' => 'Сатин', 'slug' => 'satin', 'description' => 'Сатиновое покрытие', 'order' => 3],
            ['title' => 'Лаковый', 'slug' => 'lakovyy', 'description' => 'Лаковое покрытие', 'order' => 4],
            ['title' => 'Тканевый', 'slug' => 'tkanevyy', 'description' => 'Тканевое покрытие', 'order' => 5],
        ];

        foreach ($textures as $texture) {
            Texture::firstOrCreate(
                ['slug' => $texture['slug'], 'user_id' => null],
                array_merge($texture, ['user_id' => null, 'active' => true])
            );
        }
    }
}

