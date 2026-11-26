<?php

use App\Enums\AuditEvent;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use function Livewire\Volt\{layout, state};

layout('layouts.guest');

state([
    'email' => '',
    'status' => '',
    'statusType' => 'info',
]);

$sendResetLink = function (AuditLogger $audit): void {
    $this->status = '';
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

    $this->validate([
        'email' => ['required', 'email'],
    ], [], [
        'email' => __('auth.email'),
    ]);

    $key = 'password-reset:'.Str::lower($this->email).'|'.request()->ip();

    if (RateLimiter::tooManyAttempts($key, 3)) {
        throw ValidationException::withMessages([
            'email' => __('auth.throttled', ['seconds' => RateLimiter::availableIn($key)]),
        ]);
    }

    RateLimiter::hit($key, 60);

    $user = User::query()->where('email', $this->email)->first();
    $result = Password::sendResetLink(['email' => $this->email]);

    if ($result === Password::ResetLinkSent && $user) {
        $audit->log(
            AuditEvent::PasswordResetRequested,
            $user,
            description: 'Password reset link requested',
            actor: $user,
        );
    }

    $this->status = __('auth.password_reset_sent');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

?>

<div>
    <h1 class="mb-2">{{ __('auth.forgot_title') }}</h1>
    <p>{{ __('auth.forgot_subtitle') }}</p>


    <form class="lr-auth__form" wire:submit="sendResetLink">
        <div class="mb-4">
            <label for="forgot-email" class="form-label">{{ __('auth.email') }}</label>
            <input id="forgot-email" type="email" wire:model="email" autocomplete="username" autofocus
                class="form-control @error('email') is-invalid @enderror">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary btn-lg w-100" wire:loading.attr="disabled">
            <span wire:loading.remove>{{ __('auth.send_reset_link') }}</span>
            <span wire:loading>{{ __('common.loading') }}</span>
        </button>

        <div class="text-center mt-4">
            <a href="{{ route('login') }}">{{ __('auth.back_to_login') }}</a>
        </div>
    </form>
</div>
