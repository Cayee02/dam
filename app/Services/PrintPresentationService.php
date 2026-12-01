<?php

namespace App\Services;

use App\Models\KitchenStation;
use App\Models\RestaurantProfile;

/**
 * Normaliza la configuración de impresión para todas las vistas térmicas.
 *
 * La configuración de /settings/sales-print aplica a comprobante, precuenta y
 * comanda. La estación de cocina sólo puede fijar el ancho de papel.
 */
class PrintPresentationService
{
    /** @return array<string, mixed> */
    public function settings(?KitchenStation $station = null): array
    {
        $settings = RestaurantProfile::current()->salesPrintSettings();

        if ($station && in_array((string) $station->paper_size, ['58', '80'], true)) {
            $settings['paper'] = (string) $station->paper_size;
        }

        return $settings;
    }

    /** @param  array<string, mixed>  $settings */
    public function fontPx(array $settings): int
    {
        return match ($settings['font_size'] ?? 'small') {
            'large' => 14,
            'medium' => 12,
            default => 10,
        };
    }

    /** @param  array<string, mixed>  $settings */
    public function weight(array $settings): int
    {
        return match ($settings['intensity'] ?? 'high') {
            'normal' => 400,
            'max' => 800,
            default => 600,
        };
    }

    /** @param  array<string, mixed>  $settings */
    public function copies(array $settings): int
    {
        return max(1, min(3, (int) ($settings['copies'] ?? 1)));
    }

    /** @param  array<string, mixed>  $settings */
    public function chars(array $settings): int
    {
        return match (((string) ($settings['paper'] ?? '80')).'-'.($settings['font_size'] ?? 'small')) {
            '80-small' => 51,
            '80-medium' => 42,
            '80-large' => 34,
            '58-small' => 35,
            '58-medium' => 29,
            default => 24,
        };
    }
}
