<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Models\Category;
use App\Models\KitchenStation;
use App\Models\Product;
use Database\Seeders\KitchenStationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DamMenuImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KitchenStationSeeder::class);
    }

    public function test_it_imports_the_dam_menu(): void
    {
        $this->artisan('app:import-dam-menu')->assertSuccessful();

        $this->assertSame(13, Category::query()->where('is_active', true)->count());
        $this->assertSame(74, Product::query()->where('is_available', true)->count());

        $wagyu = Product::query()->where('name', 'Wagyu 200 g')->firstOrFail();

        $this->assertSame('175000.0000', (string) $wagyu->price);
        $this->assertSame(Currency::PYG, $wagyu->currency);
        $this->assertSame('products/dam/dam-p05-03.jpg', $wagyu->image_path);
        $this->assertSame('Wagyu 200 g', $wagyu->translate('name', 'en'));
        $this->assertSame('와규 200g', $wagyu->translate('name', 'ko'));
        $this->assertSame('COC', $wagyu->kitchenStation->code);

        $banchan = Product::query()->where('name', 'Banchan')->firstOrFail();

        $this->assertSame('0.0000', (string) $banchan->price);
    }

    public function test_it_is_idempotent(): void
    {
        $this->artisan('app:import-dam-menu')->assertSuccessful();
        $this->artisan('app:import-dam-menu')->assertSuccessful();

        $this->assertSame(13, Category::query()->count());
        $this->assertSame(74, Product::query()->count());
    }

    public function test_replace_deactivates_products_outside_the_menu(): void
    {
        $station = KitchenStation::query()->where('code', 'COC')->firstOrFail();
        $oldCategory = Category::query()->create(['name' => 'Demo', 'sort_order' => 99]);
        $oldProduct = Product::query()->create([
            'category_id' => $oldCategory->id,
            'kitchen_station_id' => $station->id,
            'name' => 'Buldak de prueba',
            'price' => '1000',
            'currency' => Currency::PYG,
        ]);

        $this->artisan('app:import-dam-menu', ['--replace' => true])->assertSuccessful();

        $this->assertFalse($oldProduct->fresh()->is_available);
        $this->assertFalse($oldCategory->fresh()->is_active);
        $this->assertTrue(Product::query()->where('name', 'Wagyu 200 g')->firstOrFail()->is_available);
    }
}
