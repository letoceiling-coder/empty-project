<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoomsSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roomNames = [
            'Гостиная',
            'Кухня',
            'Коридор',
            'Прихожая',
            'Зал',
            'Спальня',
            'Санузел',
            'Ванная',
            'Балкон'
        ];

        foreach ($roomNames as $roomName) {
            // Создаем общее помещение (user_id = NULL, client_address_id = NULL)
            // Такие помещения доступны всем пользователям
            Room::firstOrCreate(
                [
                    'name' => $roomName,
                    'user_id' => null,
                    'client_address_id' => null,
                ],
                [
                    'name' => $roomName,
                    'user_id' => null,
                    'client_address_id' => null,
                    'description' => "Общее помещение: {$roomName}",
                ]
            );
        }
    }
}

