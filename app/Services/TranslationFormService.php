<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;

class TranslationFormService
{
    /**
     * @return array<string, string>
     */
    public function values(Model $model, string $key, string $baseField): array
    {
        $values = [
            'es' => (string) ($model->{$baseField} ?? ''),
            'en' => '',
            'ko' => '',
        ];

        foreach ($model->translations as $translation) {
            if ($translation->key === $key
                && $translation->locale !== 'es'
                && array_key_exists($translation->locale, $values)
            ) {
                $values[$translation->locale] = $translation->value ?? '';
            }
        }

        return $values;
    }

    /**
     * Aplica el valor base al modelo y devuelve las traducciones que deben
     * guardarse después de guardar el modelo (necesita su id).
     *
     * @param  array<string, string|null>  $values
     * @return array<string, string|null>
     */
    public function apply(Model $model, string $baseField, string $key, array $values): array
    {
        $model->{$baseField} = $values['es'] ?? '';

        return [
            'en' => $values['en'] ?? null,
            'ko' => $values['ko'] ?? null,
        ];
    }
}
