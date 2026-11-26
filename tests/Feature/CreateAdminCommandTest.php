<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_first_administrator_securely(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nombre del administrador', 'Owner Test')
            ->expectsQuestion('Correo electrónico', 'owner@example.com')
            ->expectsQuestion('Contraseña (mínimo 8 caracteres)', 'secret1234')
            ->expectsQuestion('Confirmar contraseña', 'secret1234')
            ->assertSuccessful();

        $admin = User::query()->where('email', 'owner@example.com')->firstOrFail();

        $this->assertSame('Owner Test', $admin->name);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(password_verify('secret1234', $admin->password));
    }

    public function test_command_rejects_short_passwords(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nombre del administrador', 'Owner Test')
            ->expectsQuestion('Correo electrónico', 'owner@example.com')
            ->expectsQuestion('Contraseña (mínimo 8 caracteres)', 'short')
            ->expectsQuestion('Confirmar contraseña', 'short')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'owner@example.com']);
    }
}
