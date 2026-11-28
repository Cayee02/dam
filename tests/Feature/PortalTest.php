<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CustomerSession;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\User;
use App\Services\TableQrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    private function activeQr()
    {
        $user = User::factory()->admin()->create();
        $table = DiningTable::factory()->create(['name' => 'M1']);

        return $this->app->make(TableQrService::class)->generate($table, $user);
    }

    public function test_valid_qr_opens_the_customer_portal(): void
    {
        $qr = $this->activeQr();

        $this->get(route('portal.table', $qr->token))
            ->assertOk()
            ->assertSee(__('portal.welcome.greeting'))
            ->assertSee('M1')
            ->assertSee(__('portal.powered_by'))
            ->assertSee('https://leo-systems-py.com', false);
    }

    public function test_invalid_or_revoked_qr_returns_not_found(): void
    {
        $this->get(route('portal.table', 'no-existe'))->assertNotFound();

        $qr = $this->activeQr();
        $this->app->make(TableQrService::class)->revoke($qr);

        $this->get(route('portal.table', $qr->token))->assertNotFound();
    }

    public function test_menu_uses_the_existing_catalog_and_translations(): void
    {
        $qr = $this->activeQr();
        $category = Category::factory()->create(['name' => 'Principales']);
        $category->syncTranslations(['name' => ['ko' => '메인']]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Bibimbap',
            'price' => '45000.0000',
        ]);
        $product->syncTranslations(['name' => ['ko' => '비빔밥']]);

        $this->get(route('portal.menu', $qr->token))
            ->assertOk()
            ->assertSee(__('portal.menu.title'))
            ->assertSee('Bibimbap')
            ->assertSee('Gs. 45.000');

        $this->withSession(['locale' => 'ko'])
            ->get(route('portal.menu', $qr->token))
            ->assertOk()
            ->assertSee('비빔밥')
            ->assertSee('메인');
    }

    public function test_scan_is_recorded_only_once_per_visitor(): void
    {
        $qr = $this->activeQr();

        $this->get(route('portal.table', $qr->token))->assertOk();
        $this->get(route('portal.menu', $qr->token))->assertOk();

        $this->assertSame(1, $qr->fresh()->scans_count);
        $this->assertSame(1, CustomerSession::query()->count());
    }
}
