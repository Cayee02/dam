<?php

namespace Tests\Feature;

use App\Models\TableSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_uses_restaurant_branding_and_icons(): void
    {
        $response = $this->get(route('pwa.manifest'));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJson([
                'name' => 'Leo Restaurant',
                'display' => 'standalone',
                'theme_color' => '#B83A2D',
            ]);

        $this->assertStringContainsString('icon-192.png', $response->getContent());
        $this->assertStringContainsString('icon-512.png', $response->getContent());
    }

    public function test_layouts_include_pwa_meta_and_service_worker_assets(): void
    {
        $this->actingAs(User::factory()->waiter()->create())
            ->get(route('pos.tables'))
            ->assertOk()
            ->assertSee('/manifest.webmanifest', false);

        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertFileExists(public_path('icons/icon-192.png'));
        $this->assertFileExists(public_path('icons/icon-512.png'));
    }

    public function test_pos_ticket_offers_local_draft_clearly_marked_as_not_sent(): void
    {
        $user = User::factory()->waiter()->create();
        $this->actingAs($user);
        $session = TableSession::factory()->create(['opened_by' => $user->id]);

        $this->get(route('pos.session', $session->id))
            ->assertOk()
            ->assertSee(__('pos.local_draft'));
    }
}
