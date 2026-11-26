<?php

use App\Enums\AuditEvent;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use function Livewire\Volt\{layout, state};

layout('layouts.admin');

state([
    'name' => fn () => auth()->user()->name,
    'email' => fn () => auth()->user()->email,
    'current_password' => '',
    'password' => '',
    'password_confirmation' => '',
    'status' => '',
    'statusType' => 'success',
]);

$saveProfile = function (AuditLogger $audit) {
    $validated = $this->validate([
        'name' => ['required', 'string', 'max:100'],
        'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore(auth()->id())],
    ], [], [
        'name' => __('common.name'),
        'email' => __('common.email'),
    ]);

    $user = User::query()->findOrFail(auth()->id());
    $oldValues = ['name' => $user->name, 'email' => $user->email];

    $user->update($validated);

    $audit->log(AuditEvent::UserUpdated, $user, $oldValues, [
        'name' => $user->name,
        'email' => $user->email,
    ], description: 'Own profile updated');

    return redirect()
        ->route('profile.edit')
        ->with('status', __('profile.updated'));
};

$changePassword = function (AuditLogger $audit) {
    $this->validate([
        'current_password' => ['required', 'current_password'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ], [], [
        'current_password' => __('common.current_password'),
        'password' => __('common.new_password'),
    ]);

    $user = User::query()->findOrFail(auth()->id());
    $user->forceFill([
        'password' => Hash::make($this->password),
        'remember_token' => Str::random(60),
    ])->save();

    $audit->log(AuditEvent::PasswordChanged, $user);

    $this->reset(['current_password', 'password', 'password_confirmation']);

    return redirect()
        ->route('profile.edit')
        ->with('status', __('profile.password_updated'));
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('common.account') }}</span>
            <h2>{{ __('profile.title') }}</h2>
            <p>{{ __('profile.subtitle') }}</p>
        </div>
    </div>

    <x-flash />

    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <section class="lr-card h-100">
                <div class="lr-card__header">
                    <h3>{{ __('profile.personal_info') }}</h3>
                </div>
                <div class="lr-card__body">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="lr-avatar lr-avatar--brand" style="width: 52px; height: 52px; font-size: 1rem;">
                            {{ auth()->user()->initials() }}
                        </span>
                        <div>
                            <div class="fw-bold">{{ auth()->user()->name }}</div>
                            <div class="lr-text-small lr-text-muted">
                                <span class="lr-badge {{ auth()->user()->role->badgeClass() }}">
                                    {{ auth()->user()->role->label() }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <form wire:submit="saveProfile">
                        <div class="mb-3">
                            <label class="form-label" for="profile-name">{{ __('common.name') }}</label>
                            <input id="profile-name" type="text" wire:model="name"
                                class="form-control @error('name') is-invalid @enderror">
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="profile-email">{{ __('common.email') }}</label>
                            <input id="profile-email" type="email" wire:model="email"
                                class="form-control @error('email') is-invalid @enderror">
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="lr-meta mb-4">
                            <span><i class="bi bi-calendar3"></i> {{ __('profile.member_since') }}: {{ auth()->user()->created_at->translatedFormat('d M Y') }}</span>
                            <span><i class="bi bi-clock"></i> {{ __('profile.last_login') }}: {{ auth()->user()->last_login_at?->translatedFormat('d M Y H:i') ?? __('common.never') }}</span>
                        </div>

                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                            <span wire:loading.remove>{{ __('common.save') }}</span>
                            <span wire:loading>{{ __('common.saving') }}</span>
                        </button>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-6">
            <section class="lr-card h-100">
                <div class="lr-card__header">
                    <h3>{{ __('profile.security') }}</h3>
                </div>
                <div class="lr-card__body">
                    <form wire:submit="changePassword">
                        <div class="mb-3">
                            <label class="form-label" for="profile-current-password">{{ __('common.current_password') }}</label>
                            <div class="input-group">
                                <input id="profile-current-password" type="password" wire:model="current_password"
                                    autocomplete="current-password"
                                    class="form-control @error('current_password') is-invalid @enderror">
                                <button class="btn btn-soft px-3" type="button" data-lr-password-toggle="profile-current-password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text">{{ __('profile.current_password_help') }}</div>
                            @error('current_password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="profile-password">{{ __('common.new_password') }}</label>
                            <div class="input-group">
                                <input id="profile-password" type="password" wire:model="password"
                                    autocomplete="new-password"
                                    class="form-control @error('password') is-invalid @enderror">
                                <button class="btn btn-soft px-3" type="button" data-lr-password-toggle="profile-password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="profile-password-confirmation">{{ __('common.confirm') }}</label>
                            <input id="profile-password-confirmation" type="password" wire:model="password_confirmation"
                                autocomplete="new-password" class="form-control">
                        </div>

                        <p class="form-text">{{ __('profile.password_help') }}</p>

                        <button type="submit" class="btn btn-dark" wire:loading.attr="disabled">
                            <span wire:loading.remove><i class="bi bi-key"></i> {{ __('profile.change_password') }}</span>
                            <span wire:loading>{{ __('common.loading') }}</span>
                        </button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</div>
