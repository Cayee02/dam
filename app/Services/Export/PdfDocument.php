<?php

namespace App\Services\Export;

use RuntimeException;

/**
 * Generador PDF mínimo con fuentes base Helvetica/WinAnsi, sin dependencias.
 * Adecuado para reportes en español e inglés (el coreano requiere incrustar
 * una fuente Unicode y queda fuera de este generador).
 */
class PdfDocument
{
    private array $pages = [];

    private string $current = '';

    private float $width;

    private float $height;

    /** @var array<int, string> */
    private array $images = [];

    public function __construct(bool $landscape = true)
    {
        $this->width = $landscape ? 842.0 : 595.0;
        $this->height = $landscape ? 595.0 : 842.0;
    }

    public function newPage(): void
    {
        if ($this->current !== '') {
            $this->pages[] = $this->current;
        }

        $this->current = '';
    }

    public function width(): float
    {
        return $this->width;
    }

    public function height(): float
    {
        return $this->height;
    }

    private function y(float $y): float
    {
        return $this->height - $y;
    }

    /** @param array{0: float, 1: float, 2: float} $rgb */
    public function rect(float $x, float $y, float $w, float $h, array $rgb): void
    {
        $this->current .= sprintf(
            '%.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f ',
            $rgb[0], $rgb[1], $rgb[2], $x, $this->y($y + $h), $w, $h,
        );
    }

    /** @param array{0: float, 1: float, 2: float} $rgb */
    public function line(float $x1, float $y1, float $x2, float $y2, array $rgb = [0.85, 0.85, 0.85], float $width = 0.6): void
    {
        $this->current .= sprintf(
            '%.3F %.3F %.3F RG %.2F w %.2F %.2F m %.2F %.2F l S ',
            $rgb[0], $rgb[1], $rgb[2], $width, $x1, $this->y($y1), $x2, $this->y($y2),
        );
    }

    /** @param array{0: float, 1: float, 2: float} $rgb */
    public function text(float $x, float $y, string $text, float $size = 10, bool $bold = false, array $rgb = [0.15, 0.13, 0.11]): void
    {
        $encoded = mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded);
        $font = $bold ? '/F2' : '/F1';

        $this->current .= sprintf(
            '%.3F %.3F %.3F rg BT %s %.2F Tf 1 0 0 1 %.2F %.2F Tm (%s) Tj ET ',
            $rgb[0], $rgb[1], $rgb[2], $font, $size, $x, $this->y($y), $escaped,
        );
    }

    public function image(float $x, float $y, float $width, string $file): void
    {
        if (! is_file($file)) {
            return;
        }

        $size = @getimagesize($file);

        if ($size === false || $size[0] <= 0) {
            return;
        }

        $height = $width * ($size[1] / $size[0]);
        $index = count($this->images) + 1;
        $this->images[$index] = $file;

        $this->current .= sprintf(
            'q %.2F 0 0 %.2F %.2F %.2F cm /LR%d Do Q ',
            $width,
            $height,
            $x,
            $this->y($y + $height),
            $index,
        );
    }

    private static function imageObject(string $file): string
    {
        $info = getimagesize($file);
        $width = (int) $info[0];
        $height = (int) $info[1];

        $source = match ($info['mime'] ?? '') {
            'image/png' => imagecreatefrompng($file),
            'image/jpeg' => imagecreatefromjpeg($file),
            default => imagecreatefromstring((string) file_get_contents($file)),
        };

        $pixels = '';

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($source, $x, $y);
                $pixels .= chr(($rgb >> 16) & 0xFF).chr(($rgb >> 8) & 0xFF).chr($rgb & 0xFF);
            }
        }

        imagedestroy($source);
        $compressed = gzcompress($pixels, 6);

        return '<< /Type /XObject /Subtype /Image /Width '.$width.' /Height '.$height
            .' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode /Length '.strlen($compressed).' >>'
            ."\nstream\n".$compressed."\nendstream";
    }

    public function save(string $path): void
    {
        if ($this->current !== '') {
            $this->pages[] = $this->current;
            $this->current = '';
        }

        if ($this->pages === []) {
            throw new RuntimeException('El PDF no tiene páginas.');
        }

        $pageIds = [];
        $contentIds = [];
        $nextId = 5;

        foreach ($this->pages as $_) {
            $pageIds[] = $nextId;
            $contentIds[] = $nextId + 1;
            $nextId += 2;
        }

        $kids = implode(' ', array_map(fn (int $id): string => $id.' 0 R', $pageIds));

        $imageIds = [];

        foreach ($this->images as $index => $file) {
            $imageIds[$index] = $nextId++;
        }

        $xobjects = '';
        foreach ($imageIds as $index => $id) {
            $xobjects .= '/Im'.$id.' '.$id.' 0 R ';
        }

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids ['.$kids.'] /Count '.count($this->pages).' >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];

        foreach ($imageIds as $index => $id) {
            $objects[$id] = self::imageObject($this->images[$index]);
        }

        foreach ($this->pages as $index => $content) {
            foreach ($imageIds as $key => $id) {
                $content = str_replace('/LR'.$key.' Do', '/Im'.$id.' Do', $content);
            }

            $resources = '<< /Font << /F1 3 0 R /F2 4 0 R >>';

            if ($xobjects !== '') {
                $resources .= ' /XObject << '.$xobjects.'>>';
            }

            $objects[$pageIds[$index]] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.$this->width.' '.$this->height.'] '
                .'/Resources '.$resources.' /Contents '.$contentIds[$index].' 0 R >>';
            $objects[$contentIds[$index]] = '<< /Length '.strlen($content).' >>'."\nstream\n".$content."\nendstream";
        }

        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id.' 0 obj'.$body."\nendobj\n";
        }

        $xref = strlen($pdf);
        $max = max(array_keys($objects));
        $pdf .= 'xref'."\n".'0 '.($max + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($id = 1; $id <= $max; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id] ?? 0);
        }

        $pdf .= 'trailer'."\n".'<< /Size '.($max + 1).' /Root 1 0 R >>'."\n";
        $pdf .= 'startxref'."\n".$xref."\n%%EOF";

        if (file_put_contents($path, $pdf) === false) {
            throw new RuntimeException('No se pudo crear el archivo PDF.');
        }
    }
}
