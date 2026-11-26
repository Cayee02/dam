<?php

namespace Tests\Feature;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_login_page_loads(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(__('auth.login_title'));
    }

    public function test_user_can_sign_in_with_valid_credentials(): void
    {
        $user = User::factory()->create();

        Livewire::test('auth.login')
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_logs', [
            'event' => AuditEvent::AuthLogin->value,
            'user_id' => $user->id,
        ]);
    }

    public function test_inactive_user_cannot_sign_in(): void
    {
        $user = User::factory()->inactive()->create();

        Livewire::test('auth.login')
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('login')
            ->assertHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'event' => AuditEvent::AuthFailed->value,
        ]);
    }

    public function test_failed_sign_in_is_audited(): void
    {
        Livewire::test('auth.login')
            ->set('email', 'missing@example.com')
            ->set('password', 'wrong-password')
            ->call('login')
            ->assertHasErrors('email');

        $this->assertSame(1, AuditLog::query()->where('event', AuditEvent::AuthFailed->value)->count());
    }

    public function test_user_can_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'event' => AuditEvent::AuthLogout->value,
            'user_id' => $user->id,
        ]);
    }

    public function test_password_reset_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        Livewire::test('auth.forgot-password')
            ->set('email', $user->email)
            ->call('sendResetLink')
            ->assertSet('status', __('auth.password_reset_sent'));

        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertDatabaseHas('audit_logs', [
            'event' => AuditEvent::PasswordResetRequested->value,
            'user_id' => $user->id,
        ]);
    }

    public function test_locale_can_be_changed_and_invalid_locale_is_rejected(): void
    {
        $this->get('/locale/ko')->assertRedirect();
        $this->get(route('login'))->assertOk()->assertSee('로그인');

        $this->get('/locale/xx')->assertNotFound();
    }
}
