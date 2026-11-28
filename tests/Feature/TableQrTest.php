<?php

namespace Tests\Feature;

use App\Enums\TableQrStatus;
use App\Models\DiningTable;
use App\Models\TableQrCode;
use App\Models\User;
use App\Services\TableQrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TableQrTest extends TestCase
{
    use RefreshDatabase;

    public function test_generating_a_qr_uses_a_secure_token_and_revokes_the_previous_one(): void
    {
        $user = User::factory()->admin()->create();
        $table = DiningTable::factory()->create(['name' => 'M1']);
        $service = $this->app->make(TableQrService::class);

        $first = $service->generate($table, $user);
        $second = $service->generate($table, $user);

        $this->assertNotSame((string) $table->id, $second->token);
        $this->assertNotSame($first->token, $second->token);
        $this->assertSame(48, strlen($second->token));
        $this->assertSame(TableQrStatus::Revoked, $first->fresh()->status);
        $this->assertSame(TableQrStatus::Active, $second->fresh()->status);
        $this->assertSame(1, TableQrCode::query()->where('status', TableQrStatus::Active)->count());
    }

    public function test_generate_all_creates_one_qr_per_active_table(): void
    {
        $user = User::factory()->admin()->create();
        DiningTable::factory()->count(3)->create(['is_active' => true]);
        DiningTable::factory()->create(['is_active' => false]);

        $count = $this->app->make(TableQrService::class)->generateAll($user);

        $this->assertSame(3, $count);
        $this->assertSame(3, TableQrCode::query()->count());
    }

    public function test_qr_can_be_revoked(): void
    {
        $user = User::factory()->admin()->create();
        $qr = $this->app->make(TableQrService::class)->generate(DiningTable::factory()->create(), $user);

        $this->app->make(TableQrService::class)->revoke($qr, $user);

        $this->assertSame(TableQrStatus::Revoked, $qr->fresh()->status);
        $this->assertNotNull($qr->fresh()->revoked_at);
    }

    public function test_qr_png_and_pdf_are_generated(): void
    {
        $user = User::factory()->admin()->create();
        $qr = $this->app->make(TableQrService::class)->generate(DiningTable::factory()->create(['name' => 'M1']), $user);
        $service = $this->app->make(TableQrService::class);

        $png = $service->png($qr);
        $pdf = $service->pdf(TableQrCode::query()->with('table')->get());

        $this->assertStringStartsWith("\x89PNG", $png);
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('%%EOF', $pdf);
    }

    public function test_qr_page_loads_when_no_codes_exist(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        DiningTable::factory()->create(['name' => 'M1']);

        $this->get(route('dining.qr.index'))
            ->assertOk()
            ->assertSee(__('smart_dining.qr.none'));
    }

    public function test_admin_can_manage_qr_codes_but_waiter_cannot(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('dining.qr-codes')
            ->assertSee(__('smart_dining.qr.title'))
            ->call('generateAll')
            ->assertDispatched('toast');

        $this->assertSame(TableQrCode::query()->count(), DiningTable::query()->where('is_active', true)->count());

        $this->actingAs(User::factory()->waiter()->create());
        $this->get(route('dining.qr.index'))->assertForbidden();
    }
}
