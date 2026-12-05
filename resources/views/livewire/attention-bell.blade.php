<?php

use App\Services\ServiceRequestService;
use function Livewire\Volt\{mount, state};

state([
    'pending' => 0,
    'ready' => false,
]);

mount(function (ServiceRequestService $service): void {
    $this->pending = $service->pendingCount();
    $this->ready = true;
});

$refresh = function (ServiceRequestService $service): void {
    $count = $service->pendingCount();

    if ($this->ready && $count > $this->pending) {
        $this->dispatch('attention-new', count: $count);
    }

    $this->pending = $count;
};

?>

<div wire:poll.visible.8s="refresh">
    @if ($pending > 0)
        <a href="{{ route('attention.index') }}" class="lr-badge lr-badge--danger lr-attention-alert"
            aria-label="{{ __('service_requests.title') }}: {{ $pending }}">
            <i class="bi bi-bell"></i> {{ $pending }}
        </a>
    @endif
</div>
