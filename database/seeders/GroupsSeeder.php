<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class GroupsSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $groups = [
            ['name' => 'Монтаж', 'order' => 1],
            ['name' => 'Демонтаж', 'order' => 2],
            ['name' => 'Подготовка', 'order' => 3],
            ['name' => 'Отделка', 'order' => 4],
            ['name' => 'Дополнительные работы', 'order' => 5],
        ];

        foreach ($groups as $group) {
            Group::firstOrCreate(
                ['name' => $group['name'], 'user_id' => null],
                array_merge($group, ['user_id' => null])
            );
        }
    }
}

