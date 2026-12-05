<?php

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\TableQrCode;
use App\Models\User;
use App\Services\TableQrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileReadinessTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{admin: User, qr: TableQrCode} */
    private function fixture(): array
    {
        $admin = User::factory()->admin()->create();
        $table = DiningTable::factory()->create();
        $qr = $this->app->make(TableQrService::class)->generate($table, $admin);

        return compact('admin', 'qr');
    }

    public function test_portal_declares_mobile_viewport_theme_and_install_metadata(): void
    {
        ['qr' => $qr] = $this->fixture();

        $html = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Linux; Android 13; Tablet) AppleWebKit/537.36 Chrome/120 Mobile Safari/537.36',
        ])->get(route('portal.table', $qr->token))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"', $html);
        $this->assertStringContainsString('name="theme-color"', $html);
        $this->assertStringContainsString(route('portal.manifest', $qr->token), $html);
        $this->assertStringContainsString('apple-mobile-web-app-capable', $html);
        $this->assertStringContainsString('data-lr-install', $html);
    }

    public function test_portal_offers_a_separate_service_worker_and_offline_fallback(): void
    {
        ['qr' => $qr] = $this->fixture();

        $this->get(route('portal.table', $qr->token))->assertOk();

        $js = file_get_contents(resource_path('js/app.js'));
        $worker = file_get_contents(public_path('sw-portal.js'));

        $this->assertStringContainsString("classList.contains('lr-portal')", $js);
        $this->assertStringContainsString("'/sw-portal.js'", $js);
        $this->assertStringContainsString('beforeinstallprompt', $js);
        $this->assertStringContainsString('/offline.html', $worker);
        $this->assertStringContainsString('request.mode === \'navigate\'', $worker);
        $this->assertFileExists(public_path('offline.html'));
    }

    public function test_touch_targets_and_responsive_rules_are_declared(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        foreach ([
            '.lr-portal-back',
            '.lr-portal-langs a',
            '.lr-portal-primary',
            '.lr-portal-pdf-link',
            '.lr-welcome__service-icon',
        ] as $selector) {
            $this->assertStringContainsString($selector, $css);
        }

        foreach (['min-height: 44px', 'min-height: 48px', 'min-height: 56px', '@media (min-width: 768px)', 'prefers-reduced-motion'] as $rule) {
            $this->assertStringContainsString($rule, $css);
        }
    }

    public function test_pos_and_dashboard_keep_tablet_friendly_controls(): void
    {
        ['admin' => $admin] = $this->fixture();
        $this->actingAs($admin);

        $this->get(route('pos.tables'))
            ->assertOk()
            ->assertSee('lr-table-grid-pos', false)
            ->assertSee('wire:poll.visible.20s', false);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-lr-sidebar-toggle', false);
    }

    public function test_pdf_menu_link_opens_safely_in_a_new_tab(): void
    {
        ['qr' => $qr] = $this->fixture();

        $html = $this->get(route('portal.table', $qr->token))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('target="_blank" rel="noopener noreferrer"', $html);
        $this->assertStringContainsString(config('restaurant.menu_pdf.path'), $html);
    }
}
