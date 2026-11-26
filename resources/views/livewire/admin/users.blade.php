<?php

use App\Enums\AuditEvent;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use function Livewire\Volt\{computed, layout, state, usesPagination};

layout('layouts.admin');

usesPagination();

state([
    'search' => '',
    'roleFilter' => '',
    'statusFilter' => '',
    'showForm' => false,
    'editingId' => null,
    'name' => '',
    'email' => '',
    'role' => 'waiter',
    'isActive' => true,
    'password' => '',
    'password_confirmation' => '',
    'status' => '',
    'statusType' => 'success',
]);

$users = computed(function () {
    return User::query()
        ->when($this->search !== '', function ($query) {
            $search = '%'.$this->search.'%';
            $query->where(fn ($sub) => $sub->where('name', 'like', $search)->orWhere('email', 'like', $search));
        })
        ->when($this->roleFilter !== '', fn ($query) => $query->where('role', $this->roleFilter))
        ->when($this->statusFilter !== '', fn ($query) => $query->where('is_active', $this->statusFilter === 'active'))
        ->latest()
        ->paginate(config('restaurant.pagination.users', 12));
});

$create = function (): void {
    $this->reset([
        'name',
        'email',
        'password',
        'password_confirmation',
        'status',
    ]);
    $this->role = UserRole::Waiter->value;
    $this->isActive = true;
    $this->editingId = null;
    $this->showForm = true;
};

$edit = function (int $id): void {
    $user = User::query()->findOrFail($id);

    $this->name = $user->name;
    $this->email = $user->email;
    $this->role = $user->role->value;
    $this->isActive = $user->is_active;
    $this->password = '';
    $this->password_confirmation = '';
    $this->editingId = $user->id;
    $this->status = '';
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
    $this->showForm = true;
};

$cancelEdit = function (): void {
    $this->showForm = false;
    $this->editingId = null;
    $this->reset(['name', 'email', 'password', 'password_confirmation', 'status']);
};

$clearFilters = function (): void {
    $this->reset(['search', 'roleFilter', 'statusFilter']);
};

$save = function (AuditLogger $audit) {
    $roleValues = implode(',', array_column(UserRole::cases(), 'value'));

    $validated = $this->validate([
        'name' => ['required', 'string', 'max:100'],
        'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->editingId)],
        'role' => ['required', 'in:'.$roleValues],
        'isActive' => ['boolean'],
        'password' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
    ], [], [
        'name' => __('common.name'),
        'email' => __('common.email'),
        'role' => __('common.role'),
        'password' => __('common.password'),
    ]);

    $creating = $this->editingId === null;

    $newRole = UserRole::from($validated['role']);
    $willBeAdmin = $newRole->isAdmin() && (bool) $validated['isActive'];

    if (! $creating) {
        $original = User::query()->findOrFail($this->editingId);

        if ((int) $this->editingId === (int) auth()->id() && ! $willBeAdmin) {
            throw ValidationException::withMessages(['isActive' => __('users.cannot_deactivate_self')]);
        }

        if ($original->role->isAdmin() && $original->is_active && ! $willBeAdmin) {
            $activeAdmins = User::query()->active()->where('role', UserRole::Admin->value)->count();

            if ($activeAdmins <= 1) {
                throw ValidationException::withMessages(['isActive' => __('users.cannot_deactivate_last_admin')]);
            }
        }
    }

    $data = [
        'name' => $validated['name'],
        'email' => $validated['email'],
        'role' => $newRole,
        'is_active' => (bool) $validated['isActive'],
    ];

    if ($validated['password']) {
        $data['password'] = Hash::make($validated['password']);
    }

    DB::transaction(function () use ($creating, $data, $audit): void {
        if ($creating) {
            $user = User::query()->create($data);
            $audit->log(AuditEvent::UserCreated, $user, newValues: [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'is_active' => $user->is_active,
            ]);
            $this->status = __('users.created');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
        } else {
            $user = User::query()->findOrFail($this->editingId);
            $oldValues = [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'is_active' => $user->is_active,
            ];

            $user->update($data);

            $audit->log(AuditEvent::UserUpdated, $user, $oldValues, [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'is_active' => $user->is_active,
            ]);

            if ($oldValues['is_active'] !== $user->is_active) {
                $audit->log(
                    $user->is_active ? AuditEvent::UserActivated : AuditEvent::UserDeactivated,
                    $user,
                    ['is_active' => $oldValues['is_active']],
                    ['is_active' => $user->is_active],
                );
            }

            if (isset($data['password'])) {
                $audit->log(AuditEvent::UserPasswordReset, $user);
            }

            $this->status = __('users.updated');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
        }
    });

    $this->statusType = 'success';
    $this->showForm = false;
    $this->editingId = null;
    $this->reset(['password', 'password_confirmation']);
};

$toggleStatus = function (int $id, AuditLogger $audit): void {
    $user = User::query()->findOrFail($id);
    $this->statusType = 'success';

    if ((int) $id === (int) auth()->id()) {
        $this->statusType = 'danger';
        $this->status = __('users.cannot_deactivate_self');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

        return;
    }

    if ($user->is_active && $user->role->isAdmin()) {
        $activeAdmins = User::query()->active()->where('role', UserRole::Admin->value)->count();
        if ($activeAdmins <= 1) {
            $this->statusType = 'danger';
            $this->status = __('users.cannot_deactivate_last_admin');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }

            return;
        }
    }

    $old = $user->is_active;
    $user->update(['is_active' => ! $old]);

    $audit->log(
        $user->is_active ? AuditEvent::UserActivated : AuditEvent::UserDeactivated,
        $user,
        ['is_active' => $old],
        ['is_active' => $user->is_active],
    );

    $this->status = $user->is_active ? __('users.activated') : __('users.deactivated');
        if ($this->status) { $this->dispatch('toast', message: $this->status, type: $this->statusType ?? 'success'); }
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.administration') }}</span>
            <h2>{{ __('users.title') }}</h2>
            <p>{{ __('users.subtitle') }}</p>
        </div>
        @can('manage-users')
            <button type="button" class="btn btn-primary btn-lg" wire:click="create">
                <i class="bi bi-plus-lg"></i> {{ __('users.new') }}
            </button>
        @endcan
    </div>


    @if ($showForm)
        <section class="lr-card mb-4">
            <div class="lr-card__header">
                <div>
                    <h3>{{ $editingId ? __('users.edit') : __('users.create') }}</h3>
                    <p>{{ __('users.role_help') }}</p>
                </div>
                <button type="button" class="btn btn-soft btn-sm" wire:click="cancelEdit">
                    <i class="bi bi-x-lg"></i> {{ __('users.cancel_edit') }}
                </button>
            </div>
            <div class="lr-card__body">
                <form wire:submit="save">
                    <div class="lr-form-grid">
                        <div>
                            <label class="form-label" for="user-name">{{ __('common.name') }}</label>
                            <input id="user-name" type="text" wire:model="name"
                                class="form-control @error('name') is-invalid @enderror">
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="user-email">{{ __('common.email') }}</label>
                            <input id="user-email" type="email" wire:model="email"
                                class="form-control @error('email') is-invalid @enderror">
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="user-role">{{ __('common.role') }}</label>
                            <select id="user-role" wire:model="role"
                                class="form-select @error('role') is-invalid @enderror">
                                @foreach (UserRole::options() as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label">{{ __('common.status') }}</label>
                            <div class="form-check form-switch mt-2">
                                <input id="user-active" class="form-check-input" type="checkbox" role="switch"
                                    wire:model="isActive">
                                <label class="form-check-label" for="user-active">{{ __('common.active') }}</label>
                            </div>
                            <div class="form-text">{{ __('users.status_help') }}</div>
                            @error('isActive') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="user-password">{{ __('common.password') }}</label>
                            <div class="input-group">
                                <input id="user-password" type="password" wire:model="password" autocomplete="new-password"
                                    class="form-control @error('password') is-invalid @enderror">
                                <button class="btn btn-soft px-3" type="button" data-lr-password-toggle="user-password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text">
                                {{ $editingId ? __('users.password_help') : __('users.password_required') }}
                            </div>
                            @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="user-password-confirmation">{{ __('common.confirm') }}</label>
                            <input id="user-password-confirmation" type="password" wire:model="password_confirmation"
                                autocomplete="new-password" class="form-control">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <button type="button" class="btn btn-soft" wire:click="cancelEdit">{{ __('common.cancel') }}</button>
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                            <span wire:loading.remove><i class="bi bi-check2"></i> {{ __('common.save') }}</span>
                            <span wire:loading>{{ __('common.loading') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </section>
    @endif

    <section class="lr-card">
        <div class="lr-card__body">
            <div class="row g-2 mb-4">
                <div class="col-12 col-md-5">
                    <label class="form-label" for="user-search">{{ __('common.search') }}</label>
                    <input id="user-search" type="search" wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('users.search_placeholder') }}" class="form-control">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="role-filter">{{ __('common.role') }}</label>
                    <select id="role-filter" wire:model.live="roleFilter" class="form-select">
                        <option value="">{{ __('users.filter_role') }}</option>
                        @foreach (UserRole::options() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label" for="status-filter">{{ __('common.status') }}</label>
                    <select id="status-filter" wire:model.live="statusFilter" class="form-select">
                        <option value="">{{ __('users.filter_status') }}</option>
                        <option value="active">{{ __('common.active') }}</option>
                        <option value="inactive">{{ __('common.inactive') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-soft w-100"
                        wire:click="clearFilters">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('common.reset') }}
                    </button>
                </div>
            </div>

            @if ($this->users->isEmpty())
                <div class="lr-empty">
                    <span class="lr-empty__icon"><i class="bi bi-people"></i></span>
                    <h3>{{ __('users.empty') }}</h3>
                    <p>{{ __('users.empty_hint') }}</p>
                </div>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('common.name') }}</th>
                                <th>{{ __('common.role') }}</th>
                                <th>{{ __('common.status') }}</th>
                                <th>{{ __('users.last_login') }}</th>
                                <th class="text-end">{{ __('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->users as $listed)
                                <tr wire:key="user-{{ $listed->id }}">
                                    <td>
                                        <div class="lr-table__primary">
                                            <span class="lr-avatar lr-avatar--sm">{{ $listed->initials() }}</span>
                                            <div class="min-w-0">
                                                <div class="fw-semibold text-break">
                                                    {{ $listed->name }}
                                                    @if ($listed->id === auth()->id())
                                                        <span class="lr-badge">{{ __('users.you') }}</span>
                                                    @endif
                                                </div>
                                                <div class="lr-text-small lr-text-muted text-break">{{ $listed->email }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="lr-badge {{ $listed->role->badgeClass() }}">{{ $listed->role->label() }}</span>
                                    </td>
                                    <td>
                                        <span class="lr-badge {{ $listed->is_active ? 'lr-badge--active' : 'lr-badge--inactive' }}">
                                            {{ $listed->is_active ? __('common.active') : __('common.inactive') }}
                                        </span>
                                    </td>
                                    <td class="lr-text-small">
                                        {{ $listed->last_login_at?->translatedFormat('d M Y H:i') ?? __('common.never') }}
                                        <div class="lr-text-muted">{{ __('users.created_at') }}: {{ $listed->created_at->translatedFormat('d M Y') }}</div>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-soft btn-sm" wire:click="edit({{ $listed->id }})">
                                                <i class="bi bi-pencil"></i> {{ __('common.edit') }}
                                            </button>
                                            <button type="button"
                                                class="btn btn-sm {{ $listed->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                wire:click="toggleStatus({{ $listed->id }})"
                                                @if ($listed->is_active)
                                                    wire:confirm="{{ __('users.deactivate_confirm', ['name' => $listed->name]) }}"
                                                @else
                                                    wire:confirm="{{ __('users.activate_confirm', ['name' => $listed->name]) }}"
                                                @endif>
                                                <i class="bi {{ $listed->is_active ? 'bi-person-x' : 'bi-person-check' }}"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">{{ $this->users->links() }}</div>
            @endif
        </div>
    </section>
</div>
