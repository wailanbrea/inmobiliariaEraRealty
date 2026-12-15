<?php

namespace App\Modules\Properties\Services;

use Illuminate\Support\Str;

/** Separa criterios inmobiliarios de los términos que pueden aparecer en distintos campos. */
final class PropertySearchText
{
    private const ALIASES = [
        'apartamento' => ['apartamentos', 'apto', 'aptos', 'apt', 'apart', 'apartment', 'apartments', 'condo'],
        'casa' => ['casas', 'house', 'houses', 'home'],
        'villa' => ['villas'],
        'piscina' => ['piscinas', 'pool'],
        'terreno' => ['terrenos', 'land'],
        'solar' => ['solares', 'lote', 'lot'],
        'oficina' => ['oficinas', 'office'],
        'gimnasio' => ['gym'],
        'ascensor' => ['elevator'],
    ];

    public static function parse(string $text): array
    {
        $text = strtolower(Str::ascii(trim($text)));
        $text = preg_replace('/\b(?:sto\.? dgo\.?|sd)\b/', 'santo domingo', $text);
        $text = preg_replace('/\b(?:alquiler temporal|short term rental)\b/', 'temporary_rent', $text);
        $filters = [];

        // Sin moneda ni comparador, un número puede ser una referencia, no un precio.
        $amount = '(?:\d{1,3}(?:[.,]\d{3})+|\d+(?:[.,]\d+)?)';
        $currency = '(?:us\$|rd\$|usd|dop|dolares?|pesos?|dollars?|\$)';
        $pattern = '/(?<![\w-])(?:(hasta|menos de|maximo|under|up to|desde|minimo|from)\s+)?'
            ."($currency)?\\s*($amount)\\s*(millones|millon|million|mil|k)?\\s*($currency)?(?!\\w)/";
        $text = preg_replace_callback($pattern, function ($m) use (&$filters) {
            if (empty($m[1]) && empty($m[2]) && empty($m[4]) && empty($m[5])) {
                return $m[0];
            }
            $number = preg_replace('/[.,](?=\d{3}(?:[.,]|$))/', '', $m[3]);
            $value = (float) str_replace(',', '.', $number) * match ($m[4] ?? '') {
                'k', 'mil' => 1000,
                'millon', 'millones', 'million' => 1000000,
                default => 1,
            };
            $key = in_array($m[1], ['desde', 'minimo', 'from'], true) ? 'precio_min' : 'precio_max';
            $filters[$key] = $value;
            $unit = $m[2] ?: ($m[5] ?? '');
            if ($unit !== '') {
                $filters['moneda'] = preg_match('/^(rd|dop|peso)/', $unit) ? 'DOP' : 'USD';
            }

            return ' ';
        }, $text);

        foreach ([
            'habitaciones' => 'hab(?:s|itacion(?:es)?)?|dormitorios?|cuartos?|bedrooms?|beds?|br',
            'banos' => 'banos?|bathrooms?|baths?',
            'parqueos' => 'parqueos?|estacionamientos?|parking(?: spaces?)?',
            'area_min' => 'm2|metros(?: cuadrados)?|sqm',
        ] as $field => $units) {
            $text = preg_replace_callback('/\b(\d+(?:[.,]\d+)?)\s*(?:'.$units.')\b/', function ($m) use (&$filters, $field) {
                $filters[$field] = (float) str_replace(',', '.', $m[1]);

                return ' ';
            }, $text);
        }

        $terms = [];
        foreach (preg_split('/[^a-z0-9_-]+/', $text, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            if (in_array($word, ['busco', 'quiero', 'un', 'una', 'en', 'el', 'la', 'de', 'con', 'y', 'para', 'por', 'propiedad', 'propiedades', 'a', 'an', 'in', 'with', 'and', 'for', 'the'], true)) {
                continue;
            }
            $operation = match ($word) {
                'venta', 'comprar', 'compra', 'sale', 'buy' => 'sale',
                'alquiler', 'alquilar', 'renta', 'rentar', 'rent', 'rental' => 'rent',
                'temporary_rent' => 'temporary_rent',
                default => null,
            };
            if ($operation) {
                $filters['operacion'] = $operation;
            } elseif (preg_match('/^(?:amueblad[oa]s?|furnished)$/', $word)) {
                $filters['amueblada'] = true;
            } else {
                foreach (self::ALIASES as $canonical => $aliases) {
                    if (in_array($word, $aliases, true)) {
                        $word = $canonical;
                        break;
                    }
                }
                $terms[] = $word;
            }
        }

        return [$filters, array_unique($terms)];
    }
}
