<?php

namespace App\Templates;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/**
 * Draws placeholder pictures for starter templates that ship none of their
 * own: soft abstract artwork in the template's colours. Templates with drawn
 * illustrations (the portfolio, in resources/demo) use those instead. Either
 * way they go through the normal media upload so they can be replaced.
 */
final class SampleImages
{
    public const SHAPES = ['waves', 'circles', 'blocks', 'mark'];

    /**
     * @param  array{0: string, 1: string}  $colors  Two #rrggbb colours, top-left to bottom-right.
     */
    public function make(string $filename, array $colors, string $shape = 'waves', int $width = 1200, int $height = 800): UploadedFile
    {
        if (! in_array($shape, self::SHAPES, true)) {
            throw new InvalidArgumentException("Unknown sample image shape [{$shape}].");
        }

        $image = imagecreatetruecolor($width, $height);
        [$from, $to] = [$this->rgb($colors[0]), $this->rgb($colors[1])];

        // Diagonal gradient, drawn as vertical bands (fast and smooth enough).
        for ($x = 0; $x < $width; $x += 4) {
            $t = $x / max(1, $width - 1);
            $color = imagecolorallocate($image, ...$this->mix($from, $to, $t));
            imagefilledrectangle($image, $x, 0, $x + 3, $height, $color);
        }

        $light = imagecolorallocatealpha($image, 255, 255, 255, 96);
        $lighter = imagecolorallocatealpha($image, 255, 255, 255, 112);
        $shade = imagecolorallocatealpha($image, 0, 0, 0, 108);

        match ($shape) {
            'waves' => $this->waves($image, $width, $height, $light, $lighter),
            'circles' => $this->circles($image, $width, $height, $light, $shade),
            'blocks' => $this->blocks($image, $width, $height, $light, $shade),
            'mark' => $this->mark($image, $width, $height),
        };

        $path = tempnam(sys_get_temp_dir(), 'cp-sample-');
        $isPng = $shape === 'mark';
        $isPng ? imagepng($image, $path, 9) : imagejpeg($image, $path, 82);
        imagedestroy($image);

        return new UploadedFile($path, $filename, $isPng ? 'image/png' : 'image/jpeg', null, true);
    }

    private function waves(\GdImage $image, int $width, int $height, int $light, int $lighter): void
    {
        foreach ([[0.62, 70, $light], [0.74, 50, $lighter], [0.86, 36, $light]] as [$base, $amplitude, $color]) {
            $points = [0, $height];

            for ($x = 0; $x <= $width; $x += 20) {
                $points[] = $x;
                $points[] = (int) ($height * $base + sin($x / $width * M_PI * 2.2) * $amplitude);
            }

            array_push($points, $width, $height);
            imagefilledpolygon($image, $points, $color);
        }
    }

    private function circles(\GdImage $image, int $width, int $height, int $light, int $shade): void
    {
        imagefilledellipse($image, (int) ($width * 0.72), (int) ($height * 0.38), (int) ($height * 0.9), (int) ($height * 0.9), $light);
        imagefilledellipse($image, (int) ($width * 0.22), (int) ($height * 0.8), (int) ($height * 0.6), (int) ($height * 0.6), $shade);
        imagefilledellipse($image, (int) ($width * 0.45), (int) ($height * 0.2), (int) ($height * 0.25), (int) ($height * 0.25), $light);
    }

    private function blocks(\GdImage $image, int $width, int $height, int $light, int $shade): void
    {
        $unit = (int) ($height / 8);

        foreach ([[1, 1, 4, 3, $light], [5, 2, 9, 6, $shade], [2, 4, 5, 7, $light], [10, 1, 13, 4, $light]] as [$x1, $y1, $x2, $y2, $color]) {
            imagefilledrectangle($image, $x1 * $unit, $y1 * $unit, min($width, $x2 * $unit), $y2 * $unit, $color);
        }
    }

    /**
     * A simple monogram-style shape for logo rows.
     */
    private function mark(\GdImage $image, int $width, int $height): void
    {
        $white = imagecolorallocate($image, 255, 255, 255);
        $size = (int) ($height * 0.5);
        $x = (int) ($width / 2 - $size);
        $y = (int) ($height / 2 - $size / 2);

        imagefilledellipse($image, $x + (int) ($size / 2), $y + (int) ($size / 2), $size, $size, $white);
        imagefilledrectangle($image, $x + $size + 12, $y + (int) ($size * 0.2), $x + $size * 2 + 12, $y + (int) ($size * 0.4), $white);
        imagefilledrectangle($image, $x + $size + 12, $y + (int) ($size * 0.6), $x + (int) ($size * 1.6) + 12, $y + (int) ($size * 0.8), $white);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function rgb(string $hex): array
    {
        if (preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $hex, $m) !== 1) {
            throw new InvalidArgumentException("Invalid colour [{$hex}].");
        }

        return [hexdec($m[1]), hexdec($m[2]), hexdec($m[3])];
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $from
     * @param  array{0: int, 1: int, 2: int}  $to
     * @return array{0: int, 1: int, 2: int}
     */
    private function mix(array $from, array $to, float $t): array
    {
        return [
            (int) round($from[0] + ($to[0] - $from[0]) * $t),
            (int) round($from[1] + ($to[1] - $from[1]) * $t),
            (int) round($from[2] + ($to[2] - $from[2]) * $t),
        ];
    }
}
