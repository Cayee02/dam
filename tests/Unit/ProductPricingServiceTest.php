<?php

namespace Tests\Unit;

use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\Product;
use App\Services\ProductPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ProductPricingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculates_base_price_without_modifiers(): void
    {
        $product = Product::factory()->create(['price' => '100.0000']);
        $service = $this->app->make(ProductPricingService::class);

        $result = $service->calculate($product);

        $this->assertSame('100.0000', $result['base']);
        $this->assertSame('0.0000', $result['adjustments']);
        $this->assertSame('100.0000', $result['total']);
    }

    public function test_adds_selected_modifier_adjustments_with_decimal_precision(): void
    {
        $product = Product::factory()->create(['price' => '100.0000']);
        $group = ModifierGroup::factory()->create(['max_selections' => 2]);
        $product->modifierGroups()->attach($group);
        $first = Modifier::factory()->for($group, 'group')->create(['price_adjustment' => '10.0000']);
        $second = Modifier::factory()->for($group, 'group')->create(['price_adjustment' => '20.5000']);

        $result = $this->app->make(ProductPricingService::class)->calculate($product, [$first->id, $second->id]);

        $this->assertSame('130.5000', $result['total']);
        $this->assertCount(2, $result['modifiers']);
    }

    public function test_required_group_must_meet_its_minimum(): void
    {
        $product = Product::factory()->create();
        $group = ModifierGroup::factory()->required()->create(['min_selections' => 1]);
        $product->modifierGroups()->attach($group);

        $this->expectException(InvalidArgumentException::class);

        $this->app->make(ProductPricingService::class)->calculate($product);
    }

    public function test_group_cannot_exceed_its_maximum(): void
    {
        $product = Product::factory()->create();
        $group = ModifierGroup::factory()->create(['max_selections' => 1]);
        $product->modifierGroups()->attach($group);
        $first = Modifier::factory()->for($group, 'group')->create();
        $second = Modifier::factory()->for($group, 'group')->create();

        $this->expectException(InvalidArgumentException::class);

        $this->app->make(ProductPricingService::class)->calculate($product, [$first->id, $second->id]);
    }

    public function test_modifiers_from_other_products_are_rejected(): void
    {
        $product = Product::factory()->create();
        $foreignGroup = ModifierGroup::factory()->create();
        $modifier = Modifier::factory()->for($foreignGroup, 'group')->create();

        $this->expectException(InvalidArgumentException::class);

        $this->app->make(ProductPricingService::class)->calculate($product, [$modifier->id]);
    }
}
