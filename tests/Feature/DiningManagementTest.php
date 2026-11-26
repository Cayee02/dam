<?php

namespace Tests\Feature;

use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\User;
use Database\Seeders\DemoDiningSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DiningManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_area_and_table(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('dining.areas')
            ->call('create')
            ->set('name', 'Salón coreano')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('status', __('dining.areas.created'));

        $area = DiningArea::query()->where('name', 'Salón coreano')->firstOrFail();

        Livewire::test('dining.tables')
            ->call('create')
            ->set('dining_area_id', (string) $area->id)
            ->set('name', 'Mesa 1')
            ->set('capacity', 6)
            ->call('save')
            ->assertSet('status', __('dining.tables.created'));

        $table = DiningTable::query()->where('name', 'Mesa 1')->firstOrFail();

        $this->assertSame('free', $table->status()->value);
        $this->assertSame(6, $table->capacity);
    }

    public function test_demo_dining_seeder_creates_areas_and_tables(): void
    {
        $this->seed(DemoDiningSeeder::class);

        $this->assertSame(2, DiningArea::query()->count());
        $this->assertSame(12, DiningTable::query()->count());
    }

    public function test_table_capacity_can_be_changed(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $table = DiningTable::factory()->create(['capacity' => 2]);

        Livewire::test('dining.tables')
            ->call('edit', $table->id)
            ->set('capacity', 8)
            ->call('save')
            ->assertSet('status', __('dining.tables.updated'));

        $this->assertSame(8, $table->fresh()->capacity);
    }

    public function test_waiter_cannot_configure_dining_but_can_use_pos(): void
    {
        $this->actingAs(User::factory()->waiter()->create());

        $this->get(route('dining.areas.index'))->assertForbidden();
        $this->get(route('dining.tables.index'))->assertForbidden();
        $this->get(route('pos.tables'))->assertOk();
    }

    public function test_kitchen_cannot_access_pos(): void
    {
        $this->actingAs(User::factory()->kitchen()->create());

        $this->get(route('pos.tables'))->assertForbidden();
    }
}
