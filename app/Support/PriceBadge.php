<?php

namespace App\Support;

class PriceBadge
{
    public const DEFAULTS = [
        'opacity' => 85,
        'start' => '#26324f', 'end' => '#117f95', 'size' => 'medium', 'shape' => 'oval', 'font' => 17,
    ];

    public const SIZES = ['small' => '5px 12px', 'medium' => '7px 16px', 'large' => '10px 20px'];
    public const AVAILABLE_DEFAULTS = ['font' => 12] + self::DEFAULTS;
    public const AVAILABLE_SIZES = ['small' => '1px 6px', 'medium' => '2px 8px', 'large' => '4px 12px'];
    public const DETAIL_SIZES = ['small' => '2px 12px', 'medium' => '4px 16px', 'large' => '6px 20px'];

    public static function available(): array
    {
        return (array) setting('available_badge') + self::AVAILABLE_DEFAULTS;
    }
    public const SHAPES = ['oval' => '999px', 'rounded' => '10px', 'rectangle' => '0px'];

    public static function current(): array
    {
        return (array) setting('price_badge') + self::DEFAULTS;
    }

    public static function gradient(array $badge): string
    {
        $alpha = sprintf('%02x', round($badge['opacity'] * 255 / 100));
        return 'linear-gradient(115deg, '.self::readable($badge['start']).$alpha.', '.self::readable($badge['end']).$alpha.')';
    }

    // Conservar el matiz y oscurecer solo los colores que dificultan leer el blanco.
    public static function readable(string $hex): string
    {
        $rgb = sscanf($hex, '#%02x%02x%02x');
        $linear = static fn ($v) => $v <= 10 ? $v / 3294.6 : (($v / 255 + 0.055) / 1.055) ** 2.4;
        for ($percent = 100; $percent >= 0; $percent -= 5) {
            [$r, $g, $b] = array_map(fn ($v) => (int) round($v * $percent / 100), $rgb);
            if (0.2126 * $linear($r) + 0.7152 * $linear($g) + 0.0722 * $linear($b) <= 0.1833) {
                return sprintf('#%02x%02x%02x', $r, $g, $b);
            }
        }

        return '#000000';
    }
}
