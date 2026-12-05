<?php

namespace App\Services;

use App\Models\Modifier;
use App\Models\Product;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

class ProductPricingService
{
    /**
     * @param  array<int, int>  $modifierIds
     * @return array<string, mixed>
     */
    public function calculate(Product $product, array $modifierIds = [], ?string $locale = null): array
    {
        $ids = array_values(array_unique(array_filter($modifierIds, 'is_numeric')));

        $modifiers = $ids !== []
            ? Modifier::query()->whereIn('id', $ids)->where('is_available', true)->with(['group', 'translations'])->get()
            : collect();

        $groups = $product->relationLoaded('modifierGroups')
            ? $product->modifierGroups
            : $product->modifierGroups()->with('translations', 'modifiers.translations')->get();
        $allowedGroupIds = $groups->pluck('id');

        foreach ($modifiers as $modifier) {
            if (! $allowedGroupIds->contains($modifier->modifier_group_id)) {
                throw new InvalidArgumentException(__('catalog.errors.modifier_not_allowed', [
                    'name' => $modifier->translate('name', $locale),
                ]));
            }
        }

        $selectedByGroup = $modifiers->groupBy('modifier_group_id');

        foreach ($groups as $group) {
            $count = $selectedByGroup->get($group->id)?->count() ?? 0;

            if ($count > $group->max_selections) {
                throw new InvalidArgumentException(__('catalog.errors.too_many_modifiers', [
                    'group' => $group->translate('name', $locale),
                    'max' => $group->max_selections,
                ]));
            }

            if ($group->is_required && $count < $group->min_selections) {
                throw new InvalidArgumentException(__('catalog.errors.missing_required_modifier', [
                    'group' => $group->translate('name', $locale),
                    'min' => $group->min_selections,
                ]));
            }
        }

        $adjustments = BigDecimal::zero();
        foreach ($modifiers as $modifier) {
            $adjustments = $adjustments->plus($modifier->price_adjustment);
        }

        $base = BigDecimal::of($product->price)->toScale(4, RoundingMode::HalfUp);
        $total = BigDecimal::of($product->price)->plus($adjustments)->toScale(4, RoundingMode::HalfUp);

        return [
            'product' => $product,
            'modifiers' => $modifiers,
            'base' => $base->__toString(),
            'adjustments' => $adjustments->toScale(4, RoundingMode::HalfUp)->__toString(),
            'total' => $total->__toString(),
            'formatted_total' => $product->currency->format($total->__toString(), $locale),
        ];
    }
}
