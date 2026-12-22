<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use UnexpectedValueException;

class PlaceProducts
{
    private const COLUMNS = ['id', 'code', 'product_name', 'slug', 'price', 'discount_percent', 'discount_percent_2_3', 'discount_percent_4_plus', 'price_tiers', 'product_foto', 'tour_duration', 'recommendation_badge', 'dst_type', 'parent_type', 'itinerary'];

    public static function forProduct(object $product, string $locale, int $limit = 4): Collection
    {
        $products = DB::table('products')->where('lang', $locale)->where('is_visible', true)
            ->where('code', '!=', $product->code)->whereNotNull('slug')->where('slug', '!=', '')
            ->get(self::COLUMNS);

        if ($products->isEmpty()) {
            return $products;
        }

        $areas = self::areaKeysByProduct($products->concat([$product]));
        $destinationCodes = self::codes($product->dst_type);
        $activityCodes = self::codes($product->parent_type);
        $productAreas = $areas[$product->id] ?? [];

        return $products->sort(function ($a, $b) use ($areas, $destinationCodes, $activityCodes, $productAreas) {
            $rank = function ($candidate) use ($areas, $destinationCodes, $activityCodes, $productAreas) {
                if (array_intersect($destinationCodes, self::codes($candidate->dst_type))
                    || array_intersect($activityCodes, self::codes($candidate->parent_type))) {
                    return 0;
                }
                if (array_intersect($productAreas, $areas[$candidate->id] ?? [])) {
                    return 1;
                }

                return in_array($candidate->recommendation_badge, ['popular', 'top_pick'], true) ? 2 : 3;
            };

            return $rank($a) <=> $rank($b) ?: $b->id <=> $a->id;
        })->take($limit)->values();
    }

    /**
     * Products whose itinerary really contains the place, and products sharing its area.
     *
     * @param  'activity'|'destination'  $type
     * @return array{itinerary: Collection, area: Collection}
     */
    public static function forPlace(string $type, object $place, string $locale, int $areaLimit = 10): array
    {
        $products = DB::table('products')->where('lang', $locale)->where('is_visible', true)->get(self::COLUMNS);
        $table = $type === 'activity' ? 'activities' : 'destinations';
        $placeIds = DB::table($table)->where('code', $place->code)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $reference = fn (int $id) => $type.':'.$id;
        $references = array_map($reference, $placeIds);

        $itinerary = $products->filter(function ($product) use ($references) {
            try {
                $items = ProductItinerary::parse($product->itinerary);
            } catch (UnexpectedValueException) {
                return false;
            }

            return collect($items)->contains(fn ($item) => in_array($item['reference'], $references, true));
        })->values();

        [$destinationCodes, $activityCodes] = self::areaCodes($type, $place);
        $area = $products->reject(fn ($product) => $itinerary->contains('id', $product->id))
            ->filter(fn ($product) => array_intersect(self::codes($product->dst_type), $destinationCodes)
                || array_intersect(self::codes($product->parent_type), $activityCodes))
            ->shuffle()->take($areaLimit)->values();

        $activityNames = Schema::hasTable('activities') ? DB::table('activities')->where('lang', $locale)->pluck('name', 'code') : collect();
        $strip = fn ($product) => collect((array) $product)->except(['dst_type', 'itinerary'])
            ->put('highlights', collect(self::codes($product->parent_type))->map(fn ($code) => $activityNames[$code] ?? null)->filter()->values()->all())
            ->except(['parent_type'])->pipe(fn ($row) => (object) $row->all());

        return ['itinerary' => $itinerary->map($strip), 'area' => $area->map($strip)];
    }

    /** @return array<int, string[]> area keys per product id, from its destinations and activities */
    public static function areaKeysByProduct(Collection $products): array
    {
        $areas = Schema::hasTable('travel_area') ? DB::table('travel_area')->get() : collect();
        $keyById = $areas->mapWithKeys(function ($area) {
            $code = strtolower(trim((string) ($area->code ?? '')));

            return [(string) $area->id => $code !== '' ? $code : Str::slug((string) $area->name)];
        });

        $destinationAreas = Schema::hasTable('destinations')
            ? DB::table('destinations')->get(['code', 'type'])->groupBy('code')
                ->map(fn ($rows) => $rows->flatMap(fn ($row) => DestinationAreas::parse($row->type))->unique()->all())
            : collect();
        $activityAreas = Schema::hasTable('activities') && Schema::hasColumn('activities', 'area')
            ? DB::table('activities')->get(['code', 'area'])->groupBy('code')
                ->map(fn ($rows) => $rows->flatMap(fn ($row) => array_map(fn ($id) => $keyById[$id] ?? null, self::codes($row->area)))->filter()->unique()->all())
            : collect();

        $result = [];
        foreach ($products as $product) {
            $keys = [];
            foreach (self::codes($product->dst_type ?? null) as $code) {
                $keys = array_merge($keys, $destinationAreas[$code] ?? []);
            }
            foreach (self::codes($product->parent_type ?? null) as $code) {
                $keys = array_merge($keys, $activityAreas[$code] ?? []);
            }
            $result[$product->id] = array_values(array_unique($keys));
        }

        return $result;
    }

    private static function codes(?string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(';', (string) $value)), 'strlen'));
    }

    /** @return array{0: array, 1: array} destination codes and activity codes located in the place's area */
    private static function areaCodes(string $type, object $place): array
    {
        $areas = Schema::hasTable('travel_area') ? DB::table('travel_area')->get() : collect();
        $keyOf = function ($area) {
            $code = strtolower(trim((string) ($area->code ?? '')));

            return $code !== '' ? $code : Str::slug((string) $area->name);
        };

        if ($type === 'destination') {
            $keys = DestinationAreas::parse($place->type ?? null);
            $ids = $areas->filter(fn ($area) => in_array($keyOf($area), $keys, true))->pluck('id')->map(fn ($id) => (string) $id)->all();
        } else {
            $ids = self::codes($place->area ?? null);
            $keys = $areas->filter(fn ($area) => in_array((string) $area->id, $ids, true))->map($keyOf)->all();
        }

        $destinationCodes = $keys ? DB::table('destinations')->get(['code', 'type'])
            ->filter(fn ($row) => array_intersect(DestinationAreas::parse($row->type), $keys))
            ->pluck('code')->unique()->all() : [];
        $activityCodes = $ids && Schema::hasColumn('activities', 'area') ? DB::table('activities')->get(['code', 'area'])
            ->filter(fn ($row) => array_intersect(self::codes($row->area), $ids))
            ->pluck('code')->unique()->all() : [];

        if ($type === 'destination') {
            $destinationCodes[] = $place->code;
        } else {
            $activityCodes[] = $place->code;
        }

        return [array_values(array_unique($destinationCodes)), array_values(array_unique($activityCodes))];
    }
}
