<?php

namespace Database\Seeders;

use App\Enums\Currency;
use App\Models\Category;
use App\Models\KitchenStation;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Datos de ejemplo para desarrollo. No se ejecuta desde DatabaseSeeder.
 */
class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(KitchenStationSeeder::class);

        $categories = [
            ['name' => 'Platos principales', 'en' => 'Main dishes', 'ko' => '메인 요리', 'sort' => 1],
            ['name' => 'Carnes a la parrilla', 'en' => 'Grilled meats', 'ko' => '구이', 'sort' => 2],
            ['name' => 'Bebidas', 'en' => 'Drinks', 'ko' => '음료', 'sort' => 3],
        ];

        foreach ($categories as $data) {
            $category = Category::query()->firstOrCreate(
                ['name' => $data['name']],
                ['sort_order' => $data['sort'], 'is_active' => true],
            );
            $category->syncTranslations(['name' => ['en' => $data['en'], 'ko' => $data['ko']]]);
        }

        $products = [
            ['Bibimbap', '비빔밥', 'Arroz con vegetales, huevo y gochujang', 'Bibimbap with vegetables, egg and gochujang', '채소와 계란, 고추장을 곁들인 비빔밥', 45000, 1, 'COC'],
            ['Buldak', '불닭', 'Pollo picante coreano', 'Korean spicy chicken', '매운 한국식 닭요리', 52000, 1, 'COC'],
            ['Kimchi Jjigae', '김치찌개', 'Estofado de kimchi y tofu', 'Kimchi and tofu stew', '김치와 두부 찌개', 42000, 1, 'COC'],
            ['Bulgogi', '불고기', 'Carne marinada a la parrilla', 'Grilled marinated beef', '양념한 소고기 구이', 78000, 2, 'COC'],
            ['Samgyeopsal', '삼겹살', 'Panceta coreana a la parrilla', 'Grilled Korean pork belly', '구운 삼겹살', 72000, 2, 'COC'],
            ['Té de arroz', '현미차', 'Té caliente de arroz integral', 'Hot brown rice tea', '따뜻한 현미차', 12000, 3, 'BAR'],
        ];

        foreach ($products as $index => [$name, $ko, $esDesc, $enDesc, $koDesc, $price, $categoryIndex, $stationCode]) {
            $product = Product::query()->firstOrCreate(
                ['name' => $name],
                [
                    'category_id' => Category::query()->where('sort_order', $categoryIndex)->firstOrFail()->id,
                    'kitchen_station_id' => KitchenStation::query()->where('code', $stationCode)->firstOrFail()->id,
                    'description' => $esDesc,
                    'price' => (string) $price,
                    'currency' => Currency::PYG,
                    'is_available' => true,
                    'sort_order' => $index + 1,
                ],
            );

            $product->syncTranslations([
                'name' => ['en' => $name, 'ko' => $ko],
                'description' => ['en' => $enDesc, 'ko' => $koDesc],
            ]);
        }
    }
}
