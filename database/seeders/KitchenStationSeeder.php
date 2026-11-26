<?php

namespace Database\Seeders;

use App\Models\KitchenStation;
use Illuminate\Database\Seeder;

class KitchenStationSeeder extends Seeder
{
    public function run(): void
    {
        $stations = [
            [
                'name' => 'Cocina',
                'code' => 'COC',
                'sort_order' => 1,
                'paper_size' => '80',
                'translations' => ['en' => 'Kitchen', 'ko' => '주방'],
            ],
            [
                'name' => 'Bar',
                'code' => 'BAR',
                'sort_order' => 2,
                'paper_size' => '80',
                'translations' => ['en' => 'Bar', 'ko' => '바'],
            ],
            [
                'name' => 'Postres',
                'code' => 'POST',
                'sort_order' => 3,
                'paper_size' => '58',
                'translations' => ['en' => 'Desserts', 'ko' => '디저트'],
            ],
        ];

        foreach ($stations as $data) {
            $translations = $data['translations'];
            unset($data['translations']);

            $station = KitchenStation::query()->firstOrCreate(
                ['code' => $data['code']],
                $data,
            );

            $station->syncTranslations(['name' => $translations]);
        }
    }
}
