<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_all_panel_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('settings.edit'))->assertOk();
        $this->get(route('users.index'))->assertOk();
        $this->get(route('audit.index'))->assertOk();
        $this->get(route('profile.edit'))->assertOk();
    }

    public function test_waiter_can_access_dashboard_and_profile_but_not_admin_tools(): void
    {
        $waiter = User::factory()->waiter()->create();
        $this->actingAs($waiter);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('profile.edit'))->assertOk();
        $this->get(route('settings.edit'))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('audit.index'))->assertForbidden();
    }

    public function test_manager_can_view_audit_but_not_settings_or_users(): void
    {
        $manager = User::factory()->manager()->create();
        $this->actingAs($manager);

        $this->get(route('audit.index'))->assertOk();
        $this->get(route('settings.edit'))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_cashier_cannot_access_admin_tools(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);

        $this->get(route('settings.edit'))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_inactive_user_is_logged_out_on_request(): void
    {
        $user = User::factory()->inactive()->create();
        $this->actingAs($user);

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_dashboard_shows_the_developer_brand(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee(__('auth.brand_footer'))
            ->assertSee('https://leo-systems-py.com', false)
            ->assertSee('lr-developer', false)
            ->assertDontSee(__('dashboard.system.role'));
    }

    public function test_sidebar_marks_only_the_current_link_as_active(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $printersPage = $this->get(route('settings.printers'))->assertOk();

        $this->assertSame(
            0,
            substr_count($printersPage->getContent(), 'class="lr-nav-link is-active"'),
        );

        $this->assertSame(
            1,
            substr_count($this->get(route('reports.sales'))->getContent(), 'class="lr-nav-link is-active"'),
        );

        $this->get(route('settings.sales-print'))
            ->assertOk()
            ->assertSee(route('settings.printers'), false)
            ->assertSee(__('navigation.printers'));

        $this->get(route('reports.sales'))
            ->assertOk()
            ->assertSee(__('navigation.sales_print'));
    }

    public function test_login_shows_the_developer_brand_without_installation_label(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(__('auth.brand_headline'))
            ->assertSee('https://leo-systems-py.com', false)
            ->assertDontSee('Instalación individual');
    }

    public function test_layouts_include_the_preloader(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-lr-preloader', false)
            ->assertSee('lr-preloader__bar', false)
            ->assertSee('data-duration="700"', false);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-lr-preloader', false);
    }

    public function test_layouts_include_custom_confirmation_labels(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-confirm-title="'.__('common.confirm').'"', false)
            ->assertSee('data-confirm-cancel="'.__('common.cancel').'"', false);
    }

    public function test_dashboard_is_universal_and_has_no_financial_data(): void
    {
        $this->actingAs(User::factory()->waiter()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(__('dashboard.quick.pos.title'))
            ->assertDontSee(__('dashboard.quick.cash.title'))
            ->assertDontSee(__('cash.checkout.total'));
    }

    public function test_dashboard_does_not_show_stale_phase_badges(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(__('auth.brand_footer'))
            ->assertDontSee('Fase 4');
    }

    public function test_user_role_enum_exposes_expected_permissions(): void
    {
        $this->assertTrue(UserRole::Admin->canManageSettings());
        $this->assertFalse(UserRole::Cashier->canManageUsers());
        $this->assertTrue(UserRole::Manager->canViewAudit());
        $this->assertTrue(UserRole::Kitchen->canViewKitchen());
        $this->assertFalse(UserRole::Kitchen->canOperatePos());
    }
}
