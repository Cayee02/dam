<?php

namespace Tests\Feature;

use App\Enums\AuditEvent;
use App\Enums\Currency;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_category_with_translations(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('catalog.categories')
            ->call('create')
            ->set('names.es', 'Platos principales')
            ->set('names.en', 'Main dishes')
            ->set('names.ko', '메인 요리')
            ->set('sort_order', 1)
            ->call('save')
            ->assertSet('status', __('catalog.categories.created'));

        $category = Category::query()->where('name', 'Platos principales')->firstOrFail();

        $this->assertSame('Main dishes', $category->translate('name', 'en'));
        $this->assertSame('메인 요리', $category->translate('name', 'ko'));
        $this->assertSame('Platos principales', $category->translate('name', 'fr'));
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::CatalogChanged->value]);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create();

        Livewire::test('catalog.categories')
            ->call('delete', $product->category_id)
            ->assertSet('status', __('catalog.categories.has_products'));

        $this->assertDatabaseHas('categories', ['id' => $product->category_id]);
    }

    public function test_admin_can_create_product_with_price_translations_and_photo(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->admin()->create());
        $category = Category::factory()->create();
        $group = ModifierGroup::factory()->create();

        Livewire::test('catalog.products')
            ->call('create')
            ->set('category_id', (string) $category->id)
            ->set('names.es', 'Bibimbap')
            ->set('names.ko', '비빔밥')
            ->set('descriptions.es', 'Arroz con vegetales')
            ->set('price', '12500.50')
            ->set('currency', Currency::PYG->value)
            ->set('modifier_group_ids', [(string) $group->id])
            ->set('image', UploadedFile::fake()->image('bibimbap.png', 200, 200))
            ->call('save')
            ->assertSet('status', __('catalog.products.created'));

        $product = Product::query()->where('name', 'Bibimbap')->firstOrFail();

        $this->assertSame('12500.5000', $product->price);
        $this->assertSame('비빔밥', $product->translate('name', 'ko'));
        $this->assertNotNull($product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
        $this->assertTrue($product->modifierGroups->contains($group));
    }

    public function test_product_price_requires_a_non_negative_decimal(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('catalog.products')
            ->call('create')
            ->set('names.es', 'Producto')
            ->set('price', '-5')
            ->call('save')
            ->assertHasErrors('price');
    }

    public function test_admin_can_create_modifier_group_and_modifier(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('catalog.modifier-groups')
            ->call('create')
            ->set('names.es', 'Nivel de picante')
            ->set('names.en', 'Spice level')
            ->set('max_selections', 1)
            ->call('save')
            ->assertSet('status', __('catalog.modifier_groups.created'));

        $group = ModifierGroup::query()->where('name', 'Nivel de picante')->firstOrFail();

        Livewire::test('catalog.modifiers')
            ->call('create')
            ->set('modifier_group_id', (string) $group->id)
            ->set('names.es', 'Suave')
            ->set('price_adjustment', '0')
            ->call('save')
            ->assertSet('status', __('catalog.modifiers.created'));

        $this->assertDatabaseHas('modifiers', ['name' => 'Suave', 'modifier_group_id' => $group->id]);
    }

    public function test_products_index_renders_with_multiple_products_and_categories(): void
    {
        // Dos productos en categorías distintas: Eloquent sólo activa la
        // detección de carga perezosa prohibida en colecciones de 2 o más
        // filas, así que un solo producto no habría detectado que la
        // categoría no traía sus traducciones.
        $this->actingAs(User::factory()->admin()->create());
        Product::factory()->create(['category_id' => Category::factory()->create()->id]);
        Product::factory()->create(['category_id' => Category::factory()->create()->id]);

        $this->get(route('catalog.products.index'))->assertOk();
    }

    public function test_modifiers_index_renders_with_multiple_modifiers_in_the_same_group(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $group = ModifierGroup::factory()->create();
        $group->syncTranslations(['name' => ['en' => 'Sauces']]);
        Modifier::factory()->for($group, 'group')->create();
        Modifier::factory()->for($group, 'group')->create();

        $this->get(route('catalog.modifiers.index'))->assertOk();
    }

    public function test_catalog_preview_renders_with_multiple_products_and_categories(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Product::factory()->create(['category_id' => Category::factory()->create()->id]);
        Product::factory()->create(['category_id' => Category::factory()->create()->id]);

        $this->get(route('catalog.preview'))->assertOk();
    }

    public function test_catalog_preview_shows_translated_product_and_price(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $category = Category::factory()->create(['name' => 'Principales']);
        $category->syncTranslations(['name' => ['ko' => '메인', 'en' => 'Mains']]);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Bibimbap',
            'price' => '45000.0000',
            'currency' => Currency::PYG,
        ]);
        $product->syncTranslations(['name' => ['ko' => '비빔밥']]);

        $this->withSession(['locale' => 'ko'])
            ->get(route('catalog.preview'))
            ->assertOk()
            ->assertSee('비빔밥')
            ->assertSee('메인')
            ->assertSee('Gs. 45.000');
    }

    public function test_catalog_preview_can_change_cards_per_row(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Product::factory()->create();

        Livewire::test('catalog.preview')
            ->assertSet('columns', 4)
            ->assertSee('--lr-preview-cols: 4', false)
            ->call('setColumns', 8)
            ->assertSet('columns', 8)
            ->assertSee('--lr-preview-cols: 8', false)
            ->call('setColumns', 3)
            ->assertSet('columns', 4);
    }

    public function test_waiter_cannot_manage_catalog_but_can_view_preview(): void
    {
        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);

        $this->get(route('catalog.products.index'))->assertForbidden();
        $this->get(route('catalog.categories.index'))->assertForbidden();
        $this->get(route('catalog.preview'))->assertOk();
    }

    public function test_audit_log_records_catalog_changes(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('catalog.categories')
            ->call('create')
            ->set('names.es', 'Bebidas')
            ->call('save');

        $this->assertSame(1, AuditLog::query()->where('event', AuditEvent::CatalogChanged->value)->count());
    }
}
