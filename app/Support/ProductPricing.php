<?php

namespace App\Support;

class ProductPricing
{
    public static function tiers(object $product): array
    {
        return isset($product->price_tiers) && $product->price_tiers !== ''
            ? json_decode($product->price_tiers, true, 512, JSON_THROW_ON_ERROR)
            : [];
    }

    public static function forTravelers(object $product, int $travelers): array
    {
        foreach (self::tiers($product) as $tier) {
            if ($travelers >= $tier['min_travelers']
                && ($tier['max_travelers'] === null || $travelers <= $tier['max_travelers'])) {
                return self::price((float) $tier['price'], (int) $tier['discount']);
            }
        }

        return self::price((float) $product->price, travelerDiscountPercent($product, $travelers));
    }

    public static function segments(object $product): array
    {
        $boundaries = [1, 2, 4, 100000];
        foreach (self::tiers($product) as $tier) {
            $boundaries[] = (int) $tier['min_travelers'];
            if ($tier['max_travelers'] !== null) {
                $boundaries[] = (int) $tier['max_travelers'] + 1;
            }
        }
        $boundaries = array_values(array_unique($boundaries));
        sort($boundaries);
        $segments = [];
        for ($i = 0; $i < count($boundaries) - 1; $i++) {
            $min = $boundaries[$i];
            $segments[] = ['min' => $min, 'max' => $boundaries[$i + 1] - 1]
                + self::forTravelers($product, $min);
        }

        return $segments;
    }

    public static function lowest(object $product): array
    {
        $segments = self::segments($product);
        usort($segments, fn ($a, $b) => $a['unit'] <=> $b['unit']);

        return $segments[0];
    }

    private static function price(float $base, int $discount): array
    {
        return ['base' => $base, 'discount' => $discount, 'unit' => discountedPrice($base, $discount)];
    }
}
