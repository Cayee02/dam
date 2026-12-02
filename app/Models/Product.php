<?php

namespace App\Models;

use App\Enums\Currency;
use App\Models\Concerns\HasTranslations;
use App\Services\CurrencyService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'category_id',
    'kitchen_station_id',
    'name',
    'menu_code',
    'description',
    'price',
    'currency',
    'cost',
    'stock_quantity',
    'unit',
    'track_inventory',
    'is_available',
    'image_path',
    'sort_order',
])]
class Product extends Model
{
    use HasFactory, HasTranslations;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'price' => 'decimal:4',
            'cost' => 'decimal:4',
            'stock_quantity' => 'decimal:4',
            'track_inventory' => 'boolean',
            'is_available' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<KitchenStation, $this>
     */
    public function kitchenStation(): BelongsTo
    {
        return $this->belongsTo(KitchenStation::class);
    }

    /**
     * @return BelongsToMany<ModifierGroup, $this>
     */
    public function modifierGroups(): BelongsToMany
    {
        return $this->belongsToMany(ModifierGroup::class)->withPivot([]);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        $url = Storage::disk('public')->url($this->image_path);

        return parse_url($url, PHP_URL_PATH) ?: $url;
    }

    public function formattedPrice(?Currency $currency = null, ?string $locale = null): string
    {
        $target = $currency ?: $this->currency;
        $amount = $target === $this->currency
            ? $this->price
            : app(CurrencyService::class)->convert($this->price, $this->currency, $target);

        return $target->format($amount, $locale);
    }

    public function priceIn(Currency $currency, ?string $locale = null): string
    {
        return $this->formattedPrice($currency, $locale);
    }
}
