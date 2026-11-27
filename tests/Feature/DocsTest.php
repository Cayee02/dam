<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\KitchenStationSeeder;
use Database\Seeders\PaymentMethodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_open_documentation(): void
    {
        $this->get(route('docs.index'))->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_browse_documentation(): void
    {
        $this->actingAs(User::factory()->waiter()->create())
            ->get(route('docs.index'))
            ->assertOk()
            ->assertSee('Manual de uso')
            ->assertSee('lr-docs-layout', false)
            ->assertSee('lr-sidebar', false)
            ->assertSee('rel="stylesheet"', false)
            ->assertSee(route('docs.show', 'manual'), false)
            ->assertSee(route('docs.show', 'installation'), false)
            ->assertDontSee(route('docs.show', '0'), false);

        $this->get(route('docs.show', 'guia-rapida'))
            ->assertOk()
            ->assertSee('Guía rápida');

        $this->get(route('docs.show', 'dam-menu'))
            ->assertOk()
            ->assertSee('Menú DAM');

        $this->get(route('docs.show', 'no-existe'))->assertNotFound();
    }

    public function test_user_menu_links_to_documentation(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('docs.index'), false);
    }

    public function test_preflight_command_reports_success_on_seeded_installation(): void
    {
        $this->seed(PaymentMethodSeeder::class);
        $this->seed(KitchenStationSeeder::class);
        User::factory()->admin()->create();

        $this->artisan('app:preflight')->assertSuccessful();
    }
}
