<?php

namespace Tests\Feature;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\RestaurantProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_restaurant_profile_and_audit_changes(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = RestaurantProfile::current();

        $this->actingAs($admin);

        Livewire::test('admin.settings')
            ->set('commercial_name', 'Seoul House')
            ->set('tagline', 'Cocina coreana')
            ->set('phone', '0981 123 456')
            ->set('base_currency', 'USD')
            ->set('default_locale', 'ko')
            ->call('save')
            ->assertRedirect(route('settings.edit'));

        $profile->refresh();

        $this->assertSame('Seoul House', $profile->commercial_name);
        $this->assertSame('USD', $profile->base_currency->value);
        $this->assertSame('ko', $profile->default_locale);

        $this->assertDatabaseHas('audit_logs', [
            'event' => AuditEvent::SettingsUpdated->value,
            'user_id' => $admin->id,
            'auditable_type' => RestaurantProfile::class,
        ]);
    }

    public function test_settings_require_a_commercial_name_and_valid_colors(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('admin.settings')
            ->set('commercial_name', '')
            ->call('save')
            ->assertHasErrors('commercial_name');

        Livewire::test('admin.settings')
            ->set('primary_color', '#invalid')
            ->call('save')
            ->assertHasErrors('primary_color');
    }

    public function test_logo_can_be_uploaded_to_public_disk(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('admin.settings')
            ->set('logo', UploadedFile::fake()->image('logo.png', 200, 200))
            ->call('save')
            ->assertRedirect(route('settings.edit'));

        $path = RestaurantProfile::current()->logo_path;

        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_branding_colors_are_applied_after_vite_assets(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('admin.settings')
            ->set('primary_color', '#123456')
            ->call('save');

        $html = $this->get(route('dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('--lr-primary: #123456', $html);

        $vitePosition = strpos($html, 'rel="stylesheet"');
        $stylePosition = strpos($html, '--lr-primary: #123456');

        $this->assertNotFalse($vitePosition);
        $this->assertGreaterThan($vitePosition, $stylePosition);
    }

    public function test_logo_url_is_relative_to_the_current_host(): void
    {
        Storage::fake('public');

        $profile = RestaurantProfile::current();
        $profile->update(['logo_path' => 'branding/logo.png']);

        $this->assertSame('/storage/branding/logo.png', $profile->logoUrl());
    }

    public function test_toast_settings_can_be_configured(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('admin.settings')
            ->set('toast_position', 'bottom-left')
            ->set('toast_duration', 6000)
            ->set('toast_enabled', false)
            ->call('save');

        $profile = RestaurantProfile::current();

        $this->assertSame('bottom-left', $profile->toast_position);
        $this->assertSame(6000, $profile->toast_duration);
        $this->assertFalse($profile->toast_enabled);
    }

    public function test_settings_page_records_no_audit_when_nothing_changed(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('admin.settings')->call('save');

        $this->assertSame(0, AuditLog::query()->where('event', AuditEvent::SettingsUpdated->value)->count());
    }
}
