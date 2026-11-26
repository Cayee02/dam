@if (session('status') && is_string(session('status')))
    <div class="lr-alert mb-3" data-lr-auto-dismiss role="status">
        <i class="bi bi-check-circle-fill mt-1"></i>
        <span>{{ session('status') }}</span>
    </div>
@endif

@if (session('success') && is_string(session('success')))
    <div class="lr-alert mb-3" data-lr-auto-dismiss role="status">
        <i class="bi bi-check-circle-fill mt-1"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if (session('warning') && is_string(session('warning')))
    <div class="lr-alert lr-alert--warning mb-3" data-lr-auto-dismiss role="alert">
        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
        <span>{{ session('warning') }}</span>
    </div>
@endif

@if (session('error') && is_string(session('error')))
    <div class="lr-alert lr-alert--danger mb-3" data-lr-auto-dismiss role="alert">
        <i class="bi bi-x-circle-fill mt-1"></i>
        <span>{{ session('error') }}</span>
    </div>
@endif
