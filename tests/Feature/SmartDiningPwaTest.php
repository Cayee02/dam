<?php

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\RestaurantProfile;
use App\Models\TableQrCode;
use App\Models\User;
use App\Services\TableQrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SmartDiningPwaTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{admin: User, table: DiningTable, qr: TableQrCode} */
    private function fixture(): array
    {
        $admin = User::factory()->admin()->create();
        $table = DiningTable::factory()->create(['name' => 'M1']);
        $qr = $this->app->make(TableQrService::class)->generate($table, $admin);

        return compact('admin', 'table', 'qr');
    }

    public function test_manifest_is_served_for_a_valid_table_token(): void
    {
        ['qr' => $qr] = $this->fixture();
        $profile = RestaurantProfile::current();

        $response = $this->get(route('portal.manifest', $qr->token))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json');

        $data = $response->json();

        $this->assertSame($profile->commercial_name.' · Menú digital', $data['name']);
        $this->assertStringContainsString($qr->token, $data['start_url']);
        $this->assertStringContainsString($qr->token, $data['scope']);
        $this->assertSame('standalone', $data['display']);
        $this->assertSame($profile->primary_color, $data['theme_color']);
        $this->assertCount(2, $data['icons']);
    }

    public function test_manifest_rejects_an_unknown_token(): void
    {
        $this->get(route('portal.manifest', 'unknown-token'))->assertNotFound();
    }

    public function test_portal_layout_points_to_its_own_manifest_and_offers_install(): void
    {
        ['qr' => $qr] = $this->fixture();

        $this->get(route('portal.table', $qr->token))
            ->assertOk()
            ->assertSee(route('portal.manifest', $qr->token), false)
            ->assertSee('data-lr-install', false);
    }

    public function test_consumption_button_is_prominent_next_to_menu_button(): void
    {
        ['qr' => $qr] = $this->fixture();

        $this->get(route('portal.table', $qr->token))
            ->assertOk()
            ->assertSee('lr-welcome__hero', false)
            ->assertSee(__('portal.welcome.attention_title'))
            ->assertSee('class="lr-portal-primary"', false)
            ->assertSee('lr-portal-primary--outline', false)
            ->assertSee(route('portal.bill', $qr->token), false);
    }

    public function test_settings_page_requires_manage_settings_permission(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('settings.smart-dining'))
            ->assertOk()
            ->assertSee(__('smart_dining.settings.title'));

        $this->actingAs(User::factory()->waiter()->create())
            ->get(route('settings.smart-dining'))
            ->assertForbidden();
    }

    public function test_admin_can_update_smart_dining_settings(): void
    {
        ['admin' => $admin] = $this->fixture();
        $this->actingAs($admin);

        Livewire::test('settings.smart-dining')
            ->set('portal_enabled', true)
            ->set('digital_orders_enabled', false)
            ->set('order_modality', 'direct')
            ->set('waiter_requests_enabled', false)
            ->set('bill_requests_enabled', false)
            ->set('brand_enabled', false)
            ->set('welcome_message', 'Bienvenido a nuestra mesa')
            ->call('save')
            ->assertDispatched('toast');

        $settings = RestaurantProfile::current()->smartDiningSettings();

        $this->assertTrue($settings['portal_enabled']);
        $this->assertFalse($settings['digital_orders_enabled']);
        $this->assertSame('direct', $settings['order_modality']);
        $this->assertFalse($settings['waiter_requests_enabled']);
        $this->assertFalse($settings['bill_requests_enabled']);
        $this->assertFalse($settings['brand_enabled']);
        $this->assertSame('Bienvenido a nuestra mesa', $settings['welcome_message']);
    }

    public function test_cover_image_can_be_uploaded_and_removed(): void
    {
        Storage::fake('public');
        ['admin' => $admin] = $this->fixture();
        $this->actingAs($admin);

        Livewire::test('settings.smart-dining')
            ->set('cover', UploadedFile::fake()->image('cover.jpg', 1200, 600))
            ->call('save')
            ->assertDispatched('toast');

        $path = RestaurantProfile::current()->smartDiningSettings()['cover_path'];

        $this->assertNotNull($path);
        $this->assertStringStartsWith('covers/', $path);
        Storage::disk('public')->assertExists($path);

        Livewire::test('settings.smart-dining')
            ->call('removeCover')
            ->assertDispatched('toast');

        $this->assertNull(RestaurantProfile::current()->smartDiningSettings()['cover_path']);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_welcome_message_and_brand_badge_can_be_configured(): void
    {
        ['qr' => $qr] = $this->fixture();
        $profile = RestaurantProfile::current();
        $settings = $profile->smartDiningSettings();
        $settings['welcome_message'] = 'Mensaje especial de bienvenida';
        $profile->update(['smart_dining_settings' => $settings]);

        $this->get(route('portal.table', $qr->token))
            ->assertOk()
            ->assertSee('Mensaje especial de bienvenida')
            ->assertSee(__('portal.powered_by'));

        $settings['brand_enabled'] = false;
        $profile->update(['smart_dining_settings' => $settings]);

        $this->get(route('portal.table', $qr->token))
            ->assertOk()
            ->assertSee('Mensaje especial de bienvenida')
            ->assertDontSee(__('portal.powered_by'));
    }

    public function test_menu_pdf_is_available_and_linked_from_the_portal(): void
    {
        ['qr' => $qr] = $this->fixture();

        $this->assertFileExists(public_path(config('restaurant.menu_pdf.path')));

        $this->get(route('portal.table', $qr->token))
            ->assertOk()
            ->assertSee(__('portal.welcome.view_pdf'))
            ->assertSee(config('restaurant.menu_pdf.path'), false);

        $this->get(route('portal.menu', $qr->token))
            ->assertOk()
            ->assertSee(__('portal.welcome.view_pdf'));
    }

    public function test_admin_can_replace_the_menu_pdf(): void
    {
        config()->set('restaurant.menu_pdf.path', 'menus/test-menu.pdf');
        $target = public_path('menus/test-menu.pdf');

        try {
            ['admin' => $admin] = $this->fixture();
            $this->actingAs($admin);

            Livewire::test('admin.settings')
                ->set('menu_pdf', UploadedFile::fake()->create('menu.pdf', 10, 'application/pdf'))
                ->call('save');

            $this->assertFileExists($target);
        } finally {
            if (is_file($target)) {
                unlink($target);
            }
        }
    }

    public function test_admin_can_replace_the_menu_pdf_with_a_large_file(): void
    {
        config()->set('restaurant.menu_pdf.path', 'menus/test-menu-large.pdf');
        $target = public_path('menus/test-menu-large.pdf');

        try {
            ['admin' => $admin] = $this->fixture();
            $this->actingAs($admin);

            // Por encima del límite temporal por defecto de Livewire (12 MB):
            // config/livewire.php debe permitirlo igual, hasta 100 MB.
            Livewire::test('admin.settings')
                ->set('menu_pdf', UploadedFile::fake()->create('menu.pdf', 20 * 1024, 'application/pdf'))
                ->assertHasNoErrors('menu_pdf')
                ->call('save');

            $this->assertFileExists($target);
        } finally {
            if (is_file($target)) {
                unlink($target);
            }
        }
    }

    public function test_menu_pdf_upload_only_accepts_pdf_files(): void
    {
        ['admin' => $admin] = $this->fixture();
        $this->actingAs($admin);

        // El tipo no permitido se rechaza en la subida temporal de Livewire
        // (config/livewire.php), antes incluso de llegar a guardar.
        Livewire::test('admin.settings')
            ->set('menu_pdf', UploadedFile::fake()->create('menu.txt', 10, 'text/plain'))
            ->assertHasErrors('menu_pdf');
    }

    public function test_disabled_portal_returns_not_found(): void
    {
        ['qr' => $qr] = $this->fixture();
        $profile = RestaurantProfile::current();
        $settings = $profile->smartDiningSettings();
        $settings['portal_enabled'] = false;
        $profile->update(['smart_dining_settings' => $settings]);

        $this->get(route('portal.table', $qr->token))->assertNotFound();
        $this->get(route('portal.bill', $qr->token))->assertNotFound();
    }
}
