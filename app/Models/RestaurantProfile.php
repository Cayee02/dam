<?php

namespace App\Models;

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
        ];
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
