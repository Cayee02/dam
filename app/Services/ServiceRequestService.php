<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\ServiceRequestStatus;
use App\Enums\ServiceRequestType;
use App\Models\CustomerSession;
use App\Models\RestaurantProfile;
use App\Models\ServiceRequest;
use App\Models\TableQrCode;
use App\Models\User;
use RuntimeException;

class ServiceRequestService
{
    public function create(
        TableQrCode $qr,
        CustomerSession $customer,
        ServiceRequestType $type,
        ?string $message = null,
    ): ServiceRequest {
        $session = $qr->table?->activeSession;

        if (! $session) {
            throw new RuntimeException(__('service_requests.no_session'));
        }

        $settings = RestaurantProfile::current()->smartDiningSettings();

        if ($type === ServiceRequestType::Waiter && ! ($settings['waiter_requests_enabled'] ?? true)) {
            throw new RuntimeException(__('service_requests.disabled'));
        }

        if ($type === ServiceRequestType::Bill && ! ($settings['bill_requests_enabled'] ?? true)) {
            throw new RuntimeException(__('service_requests.disabled'));
        }

        $existing = ServiceRequest::query()
            ->where('table_session_id', $session->id)
            ->where('type', $type->value)
            ->where('status', ServiceRequestStatus::Pending)
            ->first();

        if ($existing) {
            throw new RuntimeException(__('service_requests.already_pending'));
        }

        $recent = ServiceRequest::query()
            ->where('customer_session_id', $customer->id)
            ->where('type', $type->value)
            ->where('created_at', '>=', now()->subMinute())
            ->exists();

        if ($recent) {
            throw new RuntimeException(__('service_requests.too_many'));
        }

        $request = ServiceRequest::query()->create([
            'table_session_id' => $session->id,
            'customer_session_id' => $customer->id,
            'type' => $type,
            'status' => ServiceRequestStatus::Pending,
            'message' => $message ?: null,
        ]);

        app(DigitalEventService::class)->recordServiceRequest($request);

        app(AuditLogger::class)->log(
            AuditEvent::ServiceRequestCreated,
            $request,
            description: 'Service request '.$type->value.' for table '.$session->table?->name,
        );

        return $request;
    }

    public function attend(ServiceRequest $request, User $user): ServiceRequest
    {
        if ($request->status !== ServiceRequestStatus::Pending) {
            return $request;
        }

        $request->update([
            'status' => ServiceRequestStatus::Attended,
            'attended_by' => $user->id,
            'attended_at' => now(),
        ]);

        app(AuditLogger::class)->log(
            AuditEvent::ServiceRequestAttended,
            $request,
            actor: $user,
            description: 'Service request attended by '.$user->name,
        );

        return $request->refresh();
    }

    public function finish(ServiceRequest $request, User $user): ServiceRequest
    {
        $request->update([
            'status' => ServiceRequestStatus::Finished,
            'finished_by' => $user->id,
            'finished_at' => now(),
        ]);

        app(AuditLogger::class)->log(
            AuditEvent::ServiceRequestFinished,
            $request,
            actor: $user,
            description: 'Service request finished by '.$user->name,
        );

        return $request->refresh();
    }

    public function pendingQuery()
    {
        return ServiceRequest::query()
            ->with(['session.table', 'customer', 'attendant'])
            ->where('status', ServiceRequestStatus::Pending)
            ->orderBy('created_at');
    }

    public function pendingCount(): int
    {
        return ServiceRequest::query()->where('status', ServiceRequestStatus::Pending)->count();
    }

    public function pendingForTable(int $tableSessionId): array
    {
        return ServiceRequest::query()
            ->where('table_session_id', $tableSessionId)
            ->where('status', ServiceRequestStatus::Pending)
            ->get()
            ->pluck('type')
            ->map(fn ($type) => $type->value)
            ->all();
    }
}
