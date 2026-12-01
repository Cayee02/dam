<?php

namespace App\Services\Export;

use Illuminate\Support\Str;

/**
 * Genera bytes ESC/POS básicos para impresoras térmicas de red.
 * Soporta iniciar, alinear, negrita, doble tamaño, texto, regla, avance y corte.
 *
 * De forma predeterminada usa CP437: el coreano se imprime desde la vista HTML.
 * Con $utf8=true se envía UTF-8 tal cual, sólo para impresoras que lo soportan.
 */
class EscPos
{
    /**
     * @param  array<int, array{type: string, text?: string, lines?: int}>  $lines
     */
    public static function build(array $lines, int $width = 48, int $copies = 1, bool $utf8 = false): string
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
                    'text' => self::wrap(self::encode((string) ($line['text'] ?? ''), $utf8), max(8, $width), $utf8)."\n",
                    default => '',
                };
            }
        }

        return $bytes;
    }

    private static function encode(string $text, bool $utf8): string
    {
        if ($utf8) {
            return $text;
        }

        $converted = @iconv('UTF-8', 'CP437//TRANSLIT', $text);

        if ($converted !== false) {
            return $converted;
        }

        return Str::ascii($text);
    }

    private static function wrap(string $text, int $width, bool $utf8): string
    {
        if (! $utf8) {
            return wordwrap($text, $width, "\n", true);
        }

        $wrapped = [];

        foreach (explode("\n", $text) as $line) {
            if (mb_strwidth($line, 'UTF-8') <= $width) {
                $wrapped[] = $line;

                continue;
            }

            $chunk = '';
            $used = 0;

            foreach (preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $character) {
                $charWidth = mb_strwidth($character, 'UTF-8');

                if ($used + $charWidth > $width && $chunk !== '') {
                    $wrapped[] = $chunk;
                    $chunk = '';
                    $used = 0;
                }

                $chunk .= $character;
                $used += $charWidth;
            }

            if ($chunk !== '') {
                $wrapped[] = $chunk;
            }
        }

        return implode("\n", $wrapped);
    }
}
