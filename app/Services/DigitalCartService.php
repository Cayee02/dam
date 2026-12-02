<?php

namespace App\Services;

use App\Models\CustomerSession;
use App\Models\Product;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Str;

class DigitalCartService
{
    /**
     * @return array<int, array{id: string, product_id: int, quantity: int, modifiers: array<int, array<int, int>>, observation: string|null}>
     */
    public function get(CustomerSession $customer): array
    {
        $cart = session('portal_cart.'.$customer->visitor_token, []);

        return is_array($cart) ? array_values($cart) : [];
    }

    /**
     * @param  array<int, array<int, int>>  $modifiers
     */
    public function add(
        CustomerSession $customer,
        int $productId,
        int $quantity,
        array $modifiers = [],
        ?string $observation = null,
    ): void {
        $product = Product::query()->whereKey($productId)->where('is_available', true)->firstOrFail();

        // Valida adicionales contra el catálogo antes de guardar; el precio se calcula siempre en servidor.
        app(ProductPricingService::class)->calculate($product, $this->flatten($modifiers));

        $cart = $this->get($customer);
        $cart[] = [
            'id' => (string) Str::uuid(),
            'product_id' => $product->id,
            'quantity' => max(1, min(99, $quantity)),
            'modifiers' => $modifiers,
            'observation' => $observation ?: null,
        ];

        session(['portal_cart.'.$customer->visitor_token => $cart]);
    }

    public function updateQuantity(CustomerSession $customer, string $lineId, int $quantity): void
    {
        $cart = $this->get($customer);

        foreach ($cart as $index => $line) {
            if ($line['id'] === $lineId) {
                $cart[$index]['quantity'] = max(1, min(99, $quantity));
            }
        }

        session(['portal_cart.'.$customer->visitor_token => $cart]);
    }

    public function remove(CustomerSession $customer, string $lineId): void
    {
        $cart = array_values(array_filter(
            $this->get($customer),
            fn (array $line): bool => $line['id'] !== $lineId,
        ));

        session(['portal_cart.'.$customer->visitor_token => $cart]);
    }

    public function clear(CustomerSession $customer): void
    {
        session()->forget('portal_cart.'.$customer->visitor_token);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function detailed(CustomerSession $customer, ?string $locale = null): array
    {
        $lines = [];

        foreach ($this->get($customer) as $line) {
            $product = Product::query()->with('translations')->find($line['product_id']);

            if (! $product || ! $product->is_available) {
                continue;
            }

            $pricing = app(ProductPricingService::class)->calculate($product, $this->flatten($line['modifiers']), $locale);
            $total = BigDecimal::of($pricing['total'])
                ->multipliedBy((string) $line['quantity'])
                ->toScale(4, RoundingMode::HalfUp)
                ->__toString();

            $lines[] = [
                ...$line,
                'product' => $product,
                'name' => $product->translate('name', $locale),
                'menu_code' => $product->menu_code,
                'modifier_names' => collect($pricing['modifiers'])
                    ->map(fn ($modifier) => $modifier->translate('name', $locale))
                    ->values()->all(),
                'unit_price' => $pricing['total'],
                'line_total' => $total,
            ];
        }

        return $lines;
    }

    /**
     * @param  array<int, array<int, int>>  $modifiers
     * @return array<int, int>
     */
    private function flatten(array $modifiers): array
    {
        return collect($modifiers)->flatten()->filter(fn ($id) => is_numeric($id))->map(fn ($id) => (int) $id)->all();
    }
}
