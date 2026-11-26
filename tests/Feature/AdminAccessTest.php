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

    public function test_user_role_enum_exposes_expected_permissions(): void
    {
        $this->assertTrue(UserRole::Admin->canManageSettings());
        $this->assertFalse(UserRole::Cashier->canManageUsers());
        $this->assertTrue(UserRole::Manager->canViewAudit());
        $this->assertTrue(UserRole::Kitchen->canViewKitchen());
        $this->assertFalse(UserRole::Kitchen->canOperatePos());
    }
}
