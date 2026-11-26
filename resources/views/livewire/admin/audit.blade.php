<?php

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use function Livewire\Volt\{computed, layout, state, usesPagination};

layout('layouts.admin');

usesPagination();

state([
    'event' => '',
    'userId' => '',
    'from' => '',
    'to' => '',
]);

$logs = computed(function () {
    return AuditLog::query()
        ->with('user')
        ->when($this->event !== '', fn ($query) => $query->where('event', $this->event))
        ->when($this->userId !== '', fn ($query) => $query->where('user_id', $this->userId))
        ->when($this->from !== '', fn ($query) => $query->whereDate('created_at', '>=', $this->from))
        ->when($this->to !== '', fn ($query) => $query->whereDate('created_at', '<=', $this->to))
        ->latest('created_at')
        ->paginate(config('restaurant.pagination.audit_logs', 20));
});

$users = computed(fn () => User::query()->orderBy('name')->get(['id', 'name']));

$clearFilters = function (): void {
    $this->reset(['event', 'userId', 'from', 'to']);
};

?>

<div>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.administration') }}</span>
            <h2>{{ __('audit.title') }}</h2>
            <p>{{ __('audit.subtitle') }}</p>
        </div>
    </div>

    <section class="lr-card">
        <div class="lr-card__body">
            <div class="row g-2 mb-4">
                <div class="col-12 col-md-3">
                    <label class="form-label" for="audit-event">{{ __('audit.filter_event') }}</label>
                    <select id="audit-event" wire:model.live="event" class="form-select">
                        <option value="">{{ __('audit.all_events') }}</option>
                        @foreach (AuditEvent::options() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="audit-user">{{ __('audit.filter_user') }}</label>
                    <select id="audit-user" wire:model.live="userId" class="form-select">
                        <option value="">{{ __('audit.all_users') }}</option>
                        @foreach ($this->users as $listed)
                            <option value="{{ $listed->id }}">{{ $listed->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label" for="audit-from">{{ __('audit.filter_from') }}</label>
                    <input id="audit-from" type="date" wire:model.live="from" class="form-control">
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label" for="audit-to">{{ __('audit.filter_to') }}</label>
                    <input id="audit-to" type="date" wire:model.live="to" class="form-control">
                </div>
                <div class="col-12 col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-soft w-100" wire:click="clearFilters">
                        <i class="bi bi-arrow-counterclockwise"></i> {{ __('common.reset') }}
                    </button>
                </div>
            </div>

            @if ($this->logs->isEmpty())
                <div class="lr-empty">
                    <span class="lr-empty__icon"><i class="bi bi-shield-check"></i></span>
                    <h3>{{ __('audit.empty') }}</h3>
                    <p>{{ __('audit.empty_hint') }}</p>
                </div>
            @else
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('audit.fields.event') }}</th>
                                <th>{{ __('audit.fields.actor') }}</th>
                                <th>{{ __('audit.fields.subject') }}</th>
                                <th>{{ __('audit.fields.date') }}</th>
                                <th>{{ __('audit.fields.ip') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->logs as $log)
                                <tr wire:key="audit-{{ $log->id }}">
                                    <td>
                                        <span class="lr-badge {{ $log->event->badgeClass() }}">
                                            {{ $log->event->label() }}
                                        </span>
                                        <div class="lr-text-small lr-text-muted">{{ $log->event->value }}</div>
                                    </td>
                                    <td>
                                        <div class="lr-table__primary">
                                            <span class="lr-avatar lr-avatar--sm lr-avatar--brand">
                                                {{ $log->user ? $log->user->initials() : 'SY' }}
                                            </span>
                                            <span class="text-break">{{ $log->actorName() }}</span>
                                        </div>
                                    </td>
                                    <td class="lr-text-small">
                                        {{ $log->auditable_type ? class_basename($log->auditable_type) : __('common.system') }}
                                        @if ($log->auditable_id)
                                            <span class="lr-text-muted">#{{ $log->auditable_id }}</span>
                                        @endif
                                    </td>
                                    <td class="lr-text-small">{{ $log->created_at->translatedFormat('d M Y H:i:s') }}</td>
                                    <td class="lr-text-small lr-text-muted">{{ $log->ip_address ?? '—' }}</td>
                                </tr>
                                <tr wire:key="audit-detail-{{ $log->id }}">
                                    <td colspan="5" class="pt-0 pb-3">
                                        <details class="lr-details">
                                            <summary>
                                                <i class="bi bi-list-ul"></i> {{ __('audit.details') }}
                                                @if ($log->description)
                                                    <span class="lr-text-muted fw-normal">· {{ $log->description }}</span>
                                                @endif
                                            </summary>
                                            <div class="row g-3 mt-1">
                                                <div class="col-12 col-md-6">
                                                    <div class="lr-text-small fw-bold mb-1">{{ __('audit.old_values') }}</div>
                                                    <pre>{{ $log->old_values ? json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : __('audit.no_changes') }}</pre>
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <div class="lr-text-small fw-bold mb-1">{{ __('audit.new_values') }}</div>
                                                    <pre>{{ $log->new_values ? json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : __('audit.no_changes') }}</pre>
                                                </div>
                                            </div>
                                        </details>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">{{ $this->logs->links() }}</div>
            @endif
        </div>
    </section>
</div>
