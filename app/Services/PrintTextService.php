<?php

namespace App\Services;

use App\Models\KitchenTicketItem;
use App\Models\Modifier;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\RestaurantProfile;
use Illuminate\Contracts\Translation\Translator;

/**
 * Textos que se imprimen siempre en español y coreano.
 *
 * Los nombres se toman de las traducciones del catálogo y se usa el snapshot
 * del pedido como respaldo, para no perder el nombre original si el producto
 * se eliminó o cambió después de enviar la comanda.
 */
class PrintTextService
{
    private ?bool $bilingual = null;

    public function __construct(private Translator $translator) {}

    /**
     * Etiqueta del sistema en ambos idiomas.
     *
     * @param  array<string, string|int|float>  $replace
     */
    public function label(string $key, array $replace = []): string
    {
        if (! $this->bilingual()) {
            return (string) $this->translator->get($key, $replace);
        }

        return $this->combine(
            (string) $this->translator->get($key, $replace, 'es'),
            (string) $this->translator->get($key, $replace, 'ko'),
        );
    }

    /**
     * Nombre del plato en ambos idiomas, con el snapshot como respaldo.
     */
    public function product(OrderItem|KitchenTicketItem|null $item): string
    {
        if (! $item) {
            return '';
        }

        $snapshot = (string) ($item instanceof OrderItem
            ? $item->product_name
            : $item->product_name);
        $product = $this->productOf($item);

        if (! $product || ! $this->bilingual()) {
            return $snapshot;
        }

        $spanish = $product->translate('name', 'es');
        $korean = $product->translate('name', 'ko');

        if ($spanish === '' && $korean === '') {
            return $snapshot;
        }

        return $this->combine($spanish ?: $snapshot, $korean);
    }

    /**
     * Nombre de un adicional, usando su snapshot cuando ya no existe en catálogo.
     */
    public function modifier(?int $modifierId, string $snapshot): string
    {
        if (! $modifierId || ! $this->bilingual()) {
            return $snapshot;
        }

        $modifier = Modifier::query()->find($modifierId);

        if (! $modifier) {
            return $snapshot;
        }

        return $this->combine($modifier->translate('name', 'es'), $modifier->translate('name', 'ko')) ?: $snapshot;
    }

    /**
     * Identificador de carta para impresión: [N.º de carta / 메뉴 번호 20].
     */
    public function menuCode(?string $code): string
    {
        $code = trim((string) $code);

        if ($code === '') {
            return '';
        }

        return '['.$this->label('catalog.fields.menu_code').' '.strtoupper($code).']';
    }

    /**
     * Código interno real del producto; nunca un dato inventado.
     */
    public function productCode(?Product $product): string
    {
        return $product ? 'P-'.$product->id : '';
    }

    public function combine(?string $spanish, ?string $korean): string
    {
        $spanish = trim((string) $spanish);
        $korean = trim((string) $korean);

        if ($spanish === '') {
            return $korean;
        }

        if ($korean === '' || $korean === $spanish) {
            return $spanish;
        }

        return $spanish.' / '.$korean;
    }

    private function bilingual(): bool
    {
        if ($this->bilingual === null) {
            $this->bilingual = (bool) (RestaurantProfile::current()->salesPrintSettings()['bilingual'] ?? true);
        }

        return $this->bilingual;
    }

    private function productOf(OrderItem|KitchenTicketItem $item): ?Product
    {
        if ($item instanceof OrderItem) {
            return $item->product;
        }

        return $item->orderItem?->product;
    }
}
