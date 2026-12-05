<?php

namespace Tests\Feature;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\DiningTable;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TableQrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_installation_has_no_tenancy_columns_or_tables(): void
    {
        $tables = collect(Schema::getTables())->pluck('name');

        $this->assertFalse($tables->contains('tenants'));
        $this->assertFalse($tables->contains('tenant'));

        foreach ($tables as $table) {
            $this->assertFalse(Schema::hasColumn($table, 'tenant_id'), $table.' no debe tener tenant_id');
        }
    }

    public function test_private_files_are_not_served_by_the_router(): void
    {
        foreach (['/.env', '/composer.json', '/storage/framework/views'] as $path) {
            $status = $this->get($path)->status();

            $this->assertContains($status, [403, 404], $path.' no debe ser servido públicamente');
        }
    }

    public function test_portal_routes_keep_the_rate_limit(): void
    {
        foreach (['portal.table', 'portal.menu', 'portal.bill', 'portal.cart', 'portal.status', 'portal.manifest'] as $name) {
            $middleware = Route::getRoutes()->getByName($name)->gatherMiddleware();

            $this->assertTrue(
                collect($middleware)->contains(fn ($entry): bool => is_string($entry) && str_contains($entry, 'throttle:portal')),
                $name.' debe conservar throttle:portal',
            );
        }
    }

    public function test_portal_rate_limit_is_scoped_per_ip_and_table_so_one_table_cannot_block_another(): void
    {
        $admin = User::factory()->admin()->create();
        $tableA = DiningTable::factory()->create();
        $tableB = DiningTable::factory()->create();
        $qrA = $this->app->make(TableQrService::class)->generate($tableA, $admin);
        $qrB = $this->app->make(TableQrService::class)->generate($tableB, $admin);

        for ($i = 0; $i < 60; $i++) {
            $this->get(route('portal.table', $qrA->token))->assertOk();
        }

        $this->get(route('portal.table', $qrA->token))->assertStatus(429);

        // Mismo IP de prueba, otra mesa: su propio límite sigue intacto.
        $this->get(route('portal.table', $qrB->token))->assertOk();
    }

    public function test_sales_exports_are_rate_limited_separately_from_the_rest_of_the_panel(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        for ($i = 0; $i < 10; $i++) {
            $this->get(route('reports.sales.export.xlsx'))->assertOk();
        }

        $this->get(route('reports.sales.export.xlsx'))->assertStatus(429);

        // El límite de exportaciones no afecta al resto del panel.
        $this->get(route('reports.sales'))->assertOk();
    }

    public function test_revoked_qr_cannot_open_the_portal_or_its_manifest(): void
    {
        $admin = User::factory()->admin()->create();
        $table = DiningTable::factory()->create();
        $qr = $this->app->make(TableQrService::class)->generate($table, $admin);

        $this->get(route('portal.table', $qr->token))->assertOk();
        $this->get(route('portal.manifest', $qr->token))->assertOk();

        $this->app->make(TableQrService::class)->revoke($qr, $admin);

        $this->get(route('portal.table', $qr->token))->assertNotFound();
        $this->get(route('portal.manifest', $qr->token))->assertNotFound();
    }

    public function test_inactive_user_session_is_closed_on_the_next_request(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $user->update(['is_active' => false]);

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_sensitive_values_are_not_stored_in_audit_logs(): void
    {
        app(AuditLogger::class)->log(
            AuditEvent::SettingsUpdated,
            null,
            [],
            [
                'password' => 'clave-super-secreta',
                'token' => 'token-super-secreto',
                '_token' => 'csrf-super-secreto',
                'safe_value' => 'visible',
            ],
        );

        $log = AuditLog::query()->latest()->firstOrFail();
        $stored = json_encode($log->new_values);

        $this->assertStringNotContainsString('clave-super-secreta', $stored);
        $this->assertStringNotContainsString('token-super-secreto', $stored);
        $this->assertStringNotContainsString('csrf-super-secreto', $stored);
        $this->assertSame('visible', $log->new_values['safe_value']);
    }

    public function test_restricted_areas_are_denied_to_unauthorized_roles(): void
    {
        $routes = [
            'settings.edit',
            'users.index',
            'audit.index',
            'reports.digital',
        ];

        foreach ([User::factory()->waiter()->create(), User::factory()->cashier()->create()] as $user) {
            $this->actingAs($user);

            foreach ($routes as $route) {
                $this->get(route($route))->assertForbidden();
            }
        }
    }

    public function test_menu_pdf_upload_is_restricted_to_pdf_files(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->get(route('settings.edit'))->assertOk();
        $this->assertFileExists(public_path(config('restaurant.menu_pdf.path')));

        $this->assertStringContainsString('accept="application/pdf,.pdf"', $this->get(route('settings.edit'))->getContent());
    }
}
