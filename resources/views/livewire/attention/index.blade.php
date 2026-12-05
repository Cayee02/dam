<?php

use App\Enums\ServiceRequestStatus;
use App\Enums\ServiceRequestType;
use App\Services\ServiceRequestService;
use function Livewire\Volt\{computed, layout};

layout('layouts.admin');

$pending = computed(fn () => app(ServiceRequestService::class)->pendingQuery()->get());

$recent = computed(fn () => \App\Models\ServiceRequest::query()
    ->with(['session.table', 'attendant'])
    ->whereIn('status', [ServiceRequestStatus::Attended, ServiceRequestStatus::Finished])
    ->where('created_at', '>=', now()->subHours(6))
    ->latest()
    ->limit(12)
    ->get());

$attend = function (int $id, ServiceRequestService $service): void {
    $request = \App\Models\ServiceRequest::query()->findOrFail($id);
    $service->attend($request, auth()->user());
    $this->dispatch('toast', message: __('service_requests.status.attended'), type: 'success');
};

$finish = function (int $id, ServiceRequestService $service): void {
    $request = \App\Models\ServiceRequest::query()->findOrFail($id);
    $service->finish($request, auth()->user());
    $this->dispatch('toast', message: __('service_requests.status.finished'), type: 'success');
};

?>

<div class="d-grid gap-4" wire:poll.visible.8s>
    <div class="lr-page-header">
        <div>
            <span class="lr-eyebrow">{{ __('navigation.operation') }}</span>
            <h2>{{ __('service_requests.title') }}</h2>
            <p>{{ __('service_requests.subtitle') }}</p>
        </div>
        <span class="lr-badge {{ $this->pending->isNotEmpty() ? 'lr-badge--danger' : '' }}">
            {{ __('service_requests.status.pending') }}: {{ $this->pending->count() }}
        </span>
    </div>

    <section class="lr-card">
        <div class="lr-card__header">
            <h3><i class="bi bi-bell"></i> {{ __('service_requests.status.pending') }}</h3>
        </div>
        <div class="lr-card__body">
            @if ($this->pending->isEmpty())
                <div class="lr-empty">
                    <span class="lr-empty__icon"><i class="bi bi-check2-circle"></i></span>
                    <h3>{{ __('service_requests.empty') }}</h3>
                </div>
            @else
                <div class="lr-attention-grid">
                    @foreach ($this->pending as $request)
                        <article class="lr-attention-card" wire:key="request-{{ $request->id }}">
                            <div class="lr-attention-card__head">
                                <span class="lr-attention-card__icon"><i class="bi {{ $request->type->icon() }}"></i></span>
                                <div>
                                    <strong>{{ $request->type->label() }}</strong>
                                    <span>{{ __('service_requests.table') }} {{ $request->session?->table?->name ?? '—' }} · {{ $request->session?->guest_count ?? 0 }} {{ __('pos.guests') }}</span>
                                </div>
                                <span class="lr-badge lr-badge--danger">{{ $request->elapsedLabel() }}</span>
                            </div>
                            @if ($request->message)
                                <p class="lr-attention-card__message">{{ $request->message }}</p>
                            @endif
                            <div class="lr-attention-card__meta">
                                <span><i class="bi bi-clock"></i> {{ $request->created_at->translatedFormat('H:i') }}</span>
                                @if ($request->attendant)
                                    <span><i class="bi bi-person"></i> {{ $request->attendant->name }}</span>
                                @endif
                            </div>
                            <div class="lr-inline">
                                @if ($request->status === ServiceRequestStatus::Pending)
                                    <button type="button" class="btn btn-primary flex-fill" wire:click="attend({{ $request->id }})">
                                        <i class="bi bi-hand-thumbs-up"></i> {{ __('service_requests.attend') }}
                                    </button>
                                @else
                                    <button type="button" class="btn btn-soft flex-fill" wire:click="finish({{ $request->id }})">
                                        <i class="bi bi-check2-circle"></i> {{ __('service_requests.finish') }}
                                    </button>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    @if ($this->recent->isNotEmpty())
        <section class="lr-card">
            <div class="lr-card__header"><h3><i class="bi bi-clock-history"></i> {{ __('service_requests.status.finished') }}</h3></div>
            <div class="lr-card__body">
                <div class="table-responsive lr-table-responsive">
                    <table class="table lr-table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('service_requests.table') }}</th>
                                <th>{{ __('service_requests.kind') }}</th>
                                <th>{{ __('service_requests.time') }}</th>
                                <th>{{ __('service_requests.state') }}</th>
                                <th>{{ __('service_requests.employee') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->recent as $request)
                                <tr>
                                    <td class="fw-bold">{{ $request->session?->table?->name ?? '—' }}</td>
                                    <td>{{ $request->type->label() }}</td>
                                    <td>{{ $request->created_at->translatedFormat('d/m H:i') }}</td>
                                    <td><span class="lr-badge {{ $request->status->badgeClass() }}">{{ $request->status->label() }}</span></td>
                                    <td>{{ $request->attendant?->name ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
</div>
