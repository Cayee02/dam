<?php

namespace App\Services\Export;

use Illuminate\Support\Str;

/**
 * Genera bytes ESC/POS básicos para impresoras térmicas de red.
 * Soporta iniciar, alinear, negrita, doble tamaño, texto, regla, avance y corte.
 */
class EscPos
{
    /**
     * @param  array<int, array{type: string, text?: string, lines?: int}>  $lines
     */
    public static function build(array $lines, int $width = 48, int $copies = 1): string
    {
        $bytes = "\x1B@";

        for ($copy = 1; $copy <= max(1, min(3, $copies)); $copy++) {
            foreach ($lines as $line) {
                $bytes .= match ($line['type']) {
                    'center' => "\x1Ba\x01",
                    'left' => "\x1Ba\x00",
                    'bold' => "\x1BE\x01",
                    'normal' => "\x1BE\x00",
                    'double' => "\x1B!\x11",
                    'size-normal' => "\x1B!\x00",
                    'rule' => str_repeat('-', max(8, $width))."\n",
                    'feed' => str_repeat("\n", max(1, $line['lines'] ?? 1)),
                    'cut' => "\n\n\x1DV\x00",
                    'text' => wordwrap(self::encode((string) ($line['text'] ?? '')), max(8, $width), "\n", true)."\n",
                    default => '',
                };
            }
        }

        return $bytes;
    }

    private static function encode(string $text): string
    {
        $converted = @iconv('UTF-8', 'CP437//TRANSLIT', $text);

        if ($converted !== false) {
            return $converted;
        }

        return Str::ascii($text);
    }
}
