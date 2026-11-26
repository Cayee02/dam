<?php

use App\Enums\AuditEvent;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use function Livewire\Volt\{layout, state};

layout('layouts.guest');

state([
    'token' => fn () => request()->route('token'),
    'email' => fn () => (string) request('email', ''),
    'password' => '',
    'password_confirmation' => '',
]);

$resetPassword = function (AuditLogger $audit) {
    $this->validate([
        'token' => ['required'],
        'email' => ['required', 'email'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ], [], [
        'email' => __('auth.email'),
        'password' => __('auth.password'),
    ]);

    $status = Password::reset(
        [
            'token' => $this->token,
            'email' => $this->email,
            'password' => $this->password,
            'password_confirmation' => $this->password_confirmation,
        ],
        function ($user) use ($audit): void {
            $user->forceFill([
                'password' => Hash::make($this->password),
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));

            $audit->log(AuditEvent::PasswordResetCompleted, $user, actor: $user);
        },
    );

    if ($status !== Password::PasswordReset) {
        throw ValidationException::withMessages([
            'email' => __('auth.password_reset_invalid'),
        ]);
    }

    return redirect()
        ->route('login')
        ->with('status', __('auth.password_reset_success'));
};

?>

<div>
    <h1 class="mb-2">{{ __('auth.reset_title') }}</h1>
    <p>{{ __('auth.reset_subtitle') }}</p>

    <form class="lr-auth__form" wire:submit="resetPassword">
        <div class="mb-3">
            <label for="reset-email" class="form-label">{{ __('auth.email') }}</label>
            <input id="reset-email" type="email" wire:model="email" autocomplete="username"
                class="form-control @error('email') is-invalid @enderror" readonly>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="reset-password" class="form-label">{{ __('auth.new_password') }}</label>
            <div class="input-group">
                <input id="reset-password" type="password" wire:model="password" autocomplete="new-password"
                    class="form-control @error('password') is-invalid @enderror">
                <button class="btn btn-soft px-3" type="button" data-lr-password-toggle="reset-password"
                    aria-label="{{ __('common.password') }}">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            @error('password')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label for="reset-password-confirmation" class="form-label">{{ __('common.confirm') }}</label>
            <input id="reset-password-confirmation" type="password" wire:model="password_confirmation"
                autocomplete="new-password" class="form-control">
        </div>

        <button type="submit" class="btn btn-primary btn-lg w-100" wire:loading.attr="disabled">
            <span wire:loading.remove>{{ __('auth.reset_password') }}</span>
            <span wire:loading>{{ __('common.loading') }}</span>
        </button>

        <div class="text-center mt-4">
            <a href="{{ route('login') }}">{{ __('auth.back_to_login') }}</a>
        </div>
    </form>
</div>
