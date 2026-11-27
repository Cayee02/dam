<?php

namespace App\Console\Commands;

use App\Enums\Currency;
use App\Models\Category;
use App\Models\KitchenStation;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ImportDamMenu extends Command
{
    protected $signature = 'app:import-dam-menu {--replace : Desactiva los productos y categorías que no estén en el menú DAM}';

    protected $description = 'Importa el menú de Restaurante DAM desde el PDF al catálogo del sistema';

    public function handle(): int
    {
        /** @var array<string, array{name: string, en: string, ko: string, sort: int, products: array<int, array<string, mixed>>}> $menu */
        $menu = require base_path('database/data/dam-menu.php');

        $station = KitchenStation::query()->where('code', 'COC')->first();

        if (! $station) {
            $this->error('No existe la estación COC. Ejecute php artisan db:seed primero.');

            return self::FAILURE;
        }

        $categoryIds = [];
        $productIds = [];
        $createdCategories = 0;
        $createdProducts = 0;
        $missingPhotos = 0;

        try {
            DB::transaction(function () use ($menu, $station, &$categoryIds, &$productIds, &$createdCategories, &$createdProducts, &$missingPhotos): void {
                foreach ($menu as $key => $data) {
                    $category = Category::query()->firstOrCreate(
                        ['name' => $data['name']],
                        ['sort_order' => $data['sort'], 'is_active' => true],
                    );

                    if ($category->wasRecentlyCreated) {
                        $createdCategories++;
                    }

                    $category->update(['sort_order' => $data['sort'], 'is_active' => true]);
                    $category->syncTranslations([
                        'name' => ['en' => $data['en'], 'ko' => $data['ko']],
                    ]);

                    $categoryIds[] = $category->id;

                    foreach ($data['products'] as $index => $item) {
                        $photoPath = null;

                        if ($item['photo']) {
                            $path = 'products/dam/'.$item['photo'];

                            if (Storage::disk('public')->exists($path)) {
                                $photoPath = $path;
                            } else {
                                $missingPhotos++;
                            }
                        }

                        $product = Product::query()->firstOrCreate(
                            ['name' => $item['name'], 'category_id' => $category->id],
                            [
                                'kitchen_station_id' => $station->id,
                                'price' => (string) $item['price'],
                                'currency' => Currency::PYG,
                                'is_available' => true,
                                'sort_order' => $index + 1,
                            ],
                        );

                        if ($product->wasRecentlyCreated) {
                            $createdProducts++;
                        }

                        $product->update([
                            'kitchen_station_id' => $station->id,
                            'description' => $item['desc'],
                            'price' => (string) $item['price'],
                            'currency' => Currency::PYG,
                            'image_path' => $photoPath,
                            'sort_order' => $index + 1,
                            'is_available' => true,
                        ]);

                        $translations = [
                            'name' => ['en' => $item['en'], 'ko' => $item['ko']],
                        ];

                        if ($item['desc_en'] || $item['desc_ko']) {
                            $translations['description'] = [
                                'en' => $item['desc_en'],
                                'ko' => $item['desc_ko'],
                            ];
                        }

                        $product->syncTranslations($translations);

                        $productIds[] = $product->id;
                    }
                }

                if ($this->option('replace')) {
                    Product::query()->whereNotIn('id', $productIds)->update(['is_available' => false]);
                    Category::query()->whereNotIn('id', $categoryIds)->update(['is_active' => false]);
                }
            });
        } catch (Throwable $exception) {
            $this->error('No se pudo importar el menú: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Menú DAM importado correctamente.');
        $this->line(sprintf(
            '  Categorías: %d procesadas (%d nuevas)',
            count($categoryIds),
            $createdCategories,
        ));
        $this->line(sprintf(
            '  Platos: %d procesados (%d nuevos)',
            count($productIds),
            $createdProducts,
        ));

        if ($missingPhotos > 0) {
            $this->warn("  Faltan {$missingPhotos} fotos en storage/app/public/products/dam/.");
        }

        if ($this->option('replace')) {
            $this->comment('  Productos y categorías fuera del menú DAM quedaron desactivados.');
        }

        return self::SUCCESS;
    }
}
