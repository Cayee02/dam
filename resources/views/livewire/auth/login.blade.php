<?php

use App\Enums\AuditEvent;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use function Livewire\Volt\{layout, state};

layout('layouts.guest');

state([
    'email' => '',
    'password' => '',
    'remember' => false,
]);

$login = function (AuditLogger $audit) {
    $this->validate([
        'email' => ['required', 'email'],
        'password' => ['required', 'string'],
    ], [], [
        'email' => __('auth.email'),
        'password' => __('auth.password'),
    ]);

    $key = 'login:'.Str::lower($this->email).'|'.request()->ip();

    if (RateLimiter::tooManyAttempts($key, 5)) {
        throw ValidationException::withMessages([
            'email' => __('auth.throttled', ['seconds' => RateLimiter::availableIn($key)]),
        ]);
    }

    $user = User::query()->where('email', $this->email)->first();

    if (Auth::attempt(['email' => $this->email, 'password' => $this->password], (bool) $this->remember)) {
        if (! Auth::user()->is_active) {
            Auth::guard('web')->logout();
            RateLimiter::hit($key, 60);
            $audit->log(AuditEvent::AuthFailed, $user, description: 'Inactive account sign-in attempt');

            throw ValidationException::withMessages(['email' => __('auth.inactive')]);
        }

        RateLimiter::clear($key);

        $authenticated = Auth::user();
        $authenticated->forceFill(['last_login_at' => now()])->save();

        session()->regenerate();

        $audit->log(AuditEvent::AuthLogin, $authenticated);

        return redirect()
            ->intended(route('dashboard'))
            ->with('status', __('auth.logged_in', ['name' => $authenticated->name]));
    }

    RateLimiter::hit($key, 60);

    $audit->log(
        AuditEvent::AuthFailed,
        $user,
        description: 'Failed sign-in attempt for '.$this->email,
    );

    throw ValidationException::withMessages(['email' => __('auth.failed')]);
};

?>

<div>
    <h1 class="mb-2">{{ __('auth.login_title') }}</h1>
    <p>{{ __('auth.login_subtitle') }}</p>

    <form class="lr-auth__form" wire:submit="login">
        <div class="mb-3">
            <label for="login-email" class="form-label">{{ __('auth.email') }}</label>
            <input id="login-email" type="email" wire:model="email" autocomplete="username" autofocus
                class="form-control @error('email') is-invalid @enderror">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="login-password" class="form-label">{{ __('auth.password') }}</label>
            <div class="input-group">
                <input id="login-password" type="password" wire:model="password" autocomplete="current-password"
                    class="form-control @error('password') is-invalid @enderror">
                <button class="btn btn-soft px-3" type="button" data-lr-password-toggle="login-password"
                    aria-label="{{ __('common.password') }}">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            @error('password')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div class="form-check mb-0">
                <input id="login-remember" class="form-check-input" type="checkbox" wire:model="remember">
                <label class="form-check-label" for="login-remember">{{ __('auth.remember') }}</label>
            </div>
            <a href="{{ route('password.request') }}">{{ __('auth.forgot') }}</a>
        </div>

        <button type="submit" class="btn btn-primary btn-lg w-100" wire:loading.attr="disabled">
            <span wire:loading.remove>{{ __('auth.login') }}</span>
            <span wire:loading>{{ __('common.loading') }}</span>
        </button>
    </form>

    <p class="text-center lr-text-small lr-text-muted mt-4 mb-0">{{ __('auth.first_login') }}</p>
</div>
