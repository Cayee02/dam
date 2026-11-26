<?php

namespace Database\Seeders;

use App\Models\DiningArea;
use App\Models\DiningTable;
use Illuminate\Database\Seeder;

/**
 * Datos de ejemplo para desarrollo. No se ejecuta desde DatabaseSeeder.
 */
class DemoDiningSeeder extends Seeder
{
    public function run(): void
    {
        $areas = [
            ['name' => 'Salón principal', 'capacity' => 8, 'tables' => 8],
            ['name' => 'Terraza', 'capacity' => 4, 'tables' => 4],
        ];

        foreach ($areas as $areaData) {
            $area = DiningArea::query()->firstOrCreate(
                ['name' => $areaData['name']],
                ['is_active' => true, 'sort_order' => $areaData['capacity']],
            );

            for ($i = 1; $i <= $areaData['tables']; $i++) {
                $name = $areaData['name'] === 'Terraza' ? 'T'.$i : 'M'.$i;

                DiningTable::query()->firstOrCreate(
                    [
                        'dining_area_id' => $area->id,
                        'name' => $name,
                    ],
                    [
                        'capacity' => $areaData['capacity'],
                        'is_active' => true,
                        'sort_order' => $i,
                    ],
                );
            }
        }
    }
}
