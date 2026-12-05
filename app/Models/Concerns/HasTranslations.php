<?php

namespace App\Models\Concerns;

use App\Models\RestaurantProfile;
use App\Models\Translation;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasTranslations
{
    /**
     * @return MorphMany<Translation, $this>
     */
    public function translations(): MorphMany
    {
        return $this->morphMany(Translation::class, 'translatable');
    }

    public function translation(string $key, ?string $locale = null): ?string
    {
        $locale = $locale ?: app()->getLocale();
        $collection = $this->translations;

        if ($collection->isEmpty()) {
            return null;
        }

        $row = $collection->first(
            fn (Translation $item) => $item->locale === $locale && $item->key === $key,
        );

        if (! $row) {
            // Sólo se consulta el idioma de respaldo de la instalación si
            // hay alguna traducción cargada; si no hay ninguna, no hace
            // falta esa consulta extra (se repetiría por cada fila sin
            // traducciones de un listado).
            $fallback = RestaurantProfile::current()->default_locale;
            $row = $collection->first(
                fn (Translation $item) => $item->locale === $fallback && $item->key === $key,
            );
        }

        return $row?->value;
    }

    public function translate(string $key, ?string $locale = null): string
    {
        return $this->translation($key, $locale) ?? (string) ($this->{$key} ?? '');
    }

    /**
     * @param  array<string, array<string, string|null>>  $valuesByKey
     */
    public function syncTranslations(array $valuesByKey): void
    {
        $supported = array_keys(config('restaurant.locales', []));

        foreach ($valuesByKey as $key => $values) {
            foreach ($values as $locale => $value) {
                if (! in_array($locale, $supported, true)) {
                    continue;
                }

                $this->translations()->updateOrCreate(
                    ['locale' => $locale, 'key' => $key],
                    ['value' => is_string($value) && trim($value) !== '' ? trim($value) : null],
                );
            }
        }

        $this->unsetRelation('translations');
    }

    public function purgeTranslations(): void
    {
        $this->translations()->delete();
        $this->unsetRelation('translations');
    }
}
