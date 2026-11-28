<?php

namespace App\Services;

use App\Enums\TableQrStatus;
use App\Models\CustomerSession;
use App\Models\RestaurantProfile;
use App\Models\TableQrCode;
use Illuminate\Support\Str;

class CustomerPortalService
{
    public function __construct(
        private TableQrService $qrService,
        private DigitalEventService $events,
    ) {}

    public function resolve(string $token): ?TableQrCode
    {
        $settings = RestaurantProfile::current()->smartDiningSettings();

        if (! ($settings['portal_enabled'] ?? true)) {
            return null;
        }

        $qr = TableQrCode::query()
            ->with('table')
            ->where('token', $token)
            ->where('status', TableQrStatus::Active)
            ->first();

        if (! $qr || ! $qr->table?->is_active) {
            return null;
        }

        $session = $this->touchCustomerSession($qr);

        if ($session['is_new']) {
            $this->qrService->recordScan($qr);
            $this->events->recordScan($qr, $session['session']);
        }

        return $qr;
    }

    /** @return array{session: CustomerSession, is_new: bool} */
    public function touchCustomerSession(TableQrCode $qr): array
    {
        $visitorToken = session('portal_visitor_token');

        if (! is_string($visitorToken) || $visitorToken === '') {
            $visitorToken = Str::random(48);
            session(['portal_visitor_token' => $visitorToken]);
        }

        $customer = CustomerSession::query()->firstOrCreate(
            ['visitor_token' => $visitorToken],
            [
                'table_qr_code_id' => $qr->id,
                'locale' => app()->getLocale(),
                'started_at' => now(),
                'last_seen_at' => now(),
            ],
        );

        $isNew = $customer->wasRecentlyCreated;

        $customer->update([
            'table_qr_code_id' => $qr->id,
            'locale' => app()->getLocale(),
            'last_seen_at' => now(),
        ]);

        return ['session' => $customer, 'is_new' => $isNew];
    }
}
