<?php

namespace Tests\Feature;

use App\Enums\AuditEvent;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UsersManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_user_with_a_role(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Livewire::test('admin.users')
            ->call('create')
            ->set('name', 'Ana Cajero')
            ->set('email', 'ana@example.com')
            ->set('role', UserRole::Cashier->value)
            ->set('password', 'secret1234')
            ->set('password_confirmation', 'secret1234')
            ->call('save')
            ->assertSet('showForm', false)
            ->assertSet('status', __('users.created'));

        $this->assertDatabaseHas('users', [
            'email' => 'ana@example.com',
            'role' => 'cashier',
            'is_active' => 1,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'event' => AuditEvent::UserCreated->value,
            'user_id' => $admin->id,
        ]);
    }

    public function test_admin_can_update_user_details_without_changing_password(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->waiter()->create(['name' => 'Mozo Uno']);
        $this->actingAs($admin);

        Livewire::test('admin.users')
            ->call('edit', $user->id)
            ->set('name', 'Mozo Dos')
            ->set('role', UserRole::Waiter->value)
            ->call('save')
            ->assertSet('status', __('users.updated'));

        $this->assertSame('Mozo Dos', $user->fresh()->name);
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Livewire::test('admin.users')
            ->call('edit', $admin->id)
            ->set('isActive', false)
            ->call('save')
            ->assertHasErrors('isActive');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_last_active_admin_cannot_be_deactivated_or_demoted(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Livewire::test('admin.users')
            ->call('edit', $admin->id)
            ->set('role', UserRole::Waiter->value)
            ->call('save')
            ->assertHasErrors('isActive');

        $this->assertTrue($admin->fresh()->role->isAdmin());
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test('admin.users')
            ->call('create')
            ->set('name', 'Otro usuario')
            ->set('email', $other->email)
            ->set('password', 'secret1234')
            ->set('password_confirmation', 'secret1234')
            ->call('save')
            ->assertHasErrors('email');
    }
}
