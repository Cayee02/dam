<?php

namespace App\Models;

use App\Enums\ChargeType;
use App\Enums\Currency;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'commercial_name',
    'tagline',
    'legal_name',
    'tax_id',
    'phone',
    'email',
    'address',
    'city',
    'country',
    'logo_path',
    'primary_color',
    'secondary_color',
    'accent_color',
    'base_currency',
    'default_locale',
    'timezone',
    'inventory_enabled',
    'toast_enabled',
    'toast_position',
    'toast_duration',
    'sales_print_settings',
    'smart_dining_settings',
    'service_charge_settings',
])]
class RestaurantProfile extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'base_currency' => Currency::class,
            'inventory_enabled' => 'boolean',
            'toast_enabled' => 'boolean',
            'toast_duration' => 'integer',
            'sales_print_settings' => 'array',
            'smart_dining_settings' => 'array',
            'service_charge_settings' => 'array',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function serviceChargeSettings(): array
    {
        return array_merge(self::defaultServiceChargeSettings(), $this->service_charge_settings ?? []);
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultServiceChargeSettings(): array
    {
        return [
            'enabled' => false,
            'type' => ChargeType::Percentage->value,
            'value' => '10.0000',
            'label' => 'Servicio',
        ];
    }

    /**
     * Snapshot del cargo por servicio vigente para guardar en un pedido
     * nuevo: si la configuración cambia después, los pedidos ya abiertos
     * no se alteran.
     *
     * @return array<string, mixed>
     */
    public function serviceChargeSnapshot(): array
    {
        $settings = $this->serviceChargeSettings();

        if (! ($settings['enabled'] ?? false)) {
            return [
                'service_charge_type' => null,
                'service_charge_value' => null,
                'service_charge_label' => null,
            ];
        }

        return [
            'service_charge_type' => $settings['type'],
            'service_charge_value' => $settings['value'],
            'service_charge_label' => $settings['label'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function salesPrintSettings(): array
    {
        return array_merge(self::defaultSalesPrintSettings(), $this->sales_print_settings ?? []);
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultSalesPrintSettings(): array
    {
        return [
            'paper' => '80',
            'copies' => 1,
            'font_size' => 'small',
            'intensity' => 'high',
            'logo' => true,
            'address' => true,
            'phone' => true,
            'barcode' => true,
            'sku' => true,
            'tax_breakdown' => true,
            'currency_equivalents' => true,
            'daily_rates' => false,
            'cashier' => false,
            'seller' => false,
            'bilingual' => true,
            'espos_utf8' => false,
            'fiscal_qr' => false,
            'auto_print' => true,
            'footer_message' => '¡Gracias por su compra!',
            'return_policy' => 'Cambios dentro de los 30 días con ticket.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function smartDiningSettings(): array
    {
        return array_merge(self::defaultSmartDiningSettings(), $this->smart_dining_settings ?? []);
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultSmartDiningSettings(): array
    {
        return [
            'portal_enabled' => true,
            'digital_orders_enabled' => true,
            'order_modality' => 'confirmation',
            'waiter_requests_enabled' => true,
            'bill_requests_enabled' => true,
            'welcome_message' => null,
            'cover_path' => null,
            'brand_enabled' => true,
        ];
    }

    public function printCharsPerLine(): int
    {
        $paper = $this->salesPrintSettings()['paper'] ?? '80';
        $font = $this->salesPrintSettings()['font_size'] ?? 'small';

        return match ($paper.'-'.$font) {
            '80-small' => 51,
            '80-medium' => 42,
            '80-large' => 34,
            '58-small' => 35,
            '58-medium' => 29,
            default => 24,
        };
    }

    public static function current(): self
    {
        return static::query()->first() ?? static::query()->create([
            'commercial_name' => config('app.name', 'Leo Restaurant'),
            'tagline' => null,
            'primary_color' => config('restaurant.branding.primary_color'),
            'secondary_color' => config('restaurant.branding.secondary_color'),
            'accent_color' => config('restaurant.branding.accent_color'),
            'base_currency' => Currency::PYG->value,
            'default_locale' => config('restaurant.default_locale', 'es'),
            'timezone' => config('app.timezone', 'America/Asuncion'),
        ]);
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        $url = Storage::disk('public')->url($this->logo_path);

        return parse_url($url, PHP_URL_PATH) ?: $url;
    }

    public function coverUrl(): ?string
    {
        $path = $this->smartDiningSettings()['cover_path'] ?? null;

        if (! is_string($path) || $path === '') {
            return null;
        }

        $url = Storage::disk('public')->url($path);

        return parse_url($url, PHP_URL_PATH) ?: $url;
    }

    public function menuPdfUrl(): string
    {
        return url(config('restaurant.menu_pdf.path', 'menus/menu.pdf'));
    }

    public function menuPdfExists(): bool
    {
        $path = public_path(config('restaurant.menu_pdf.path', 'menus/menu.pdf'));

        return is_file($path);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim($this->commercial_name)) ?: [];
        $initials = collect($parts)
            ->filter()
            ->take(2)
            ->map(fn (string $part) => Str::upper(Str::substr($part, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : 'LR';
    }

    public function completionPercentage(): int
    {
        $checks = [
            filled($this->commercial_name),
            filled($this->phone),
            filled($this->email),
            filled($this->address),
            filled($this->tax_id),
            filled($this->logo_path),
        ];

        $completed = count(array_filter($checks));

        return (int) round(($completed / count($checks)) * 100);
    }

    public function isConfigured(): bool
    {
        return $this->completionPercentage() >= 80;
    }
}
