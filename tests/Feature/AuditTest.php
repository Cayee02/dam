<?php

namespace Tests\Feature;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_audit_events(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $audit = $this->app->make(AuditLogger::class);
        $audit->log(AuditEvent::AuthLogin, $admin);
        $audit->log(AuditEvent::SettingsUpdated, $admin, description: 'Profile updated');

        Livewire::test('admin.audit')
            ->set('event', AuditEvent::AuthLogin->value)
            ->assertSee(AuditEvent::AuthLogin->label())
            ->assertDontSee('Profile updated');
    }

    public function test_audit_page_shows_system_actor_when_there_is_no_user(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $audit = $this->app->make(AuditLogger::class);
        $audit->log(AuditEvent::AuthFailed, description: 'Failed sign-in attempt');

        $this->get(route('audit.index'))
            ->assertOk()
            ->assertSee(__('audit.system'));
    }
}
