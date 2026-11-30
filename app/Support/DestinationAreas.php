<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DestinationAreas
{
    private const FALLBACK = [
        'ubud' => 'Ubud Bali',
        'south' => 'South Bali',
        'north' => 'North Bali',
        'east' => 'East Bali',
        'kintamani' => 'Kintamani Bali',
        'west' => 'West Bali',
    ];

    /** Area key (stored in destinations.type) => label, read from travel_area. */
    public static function options(): array
    {
        if (! Schema::hasTable('travel_area')) {
            return self::FALLBACK;
        }

        $options = [];
        foreach (DB::table('travel_area')->orderBy('id')->get() as $area) {
            $code = strtolower(trim((string) ($area->code ?? '')));
            $key = $code !== '' ? $code : Str::slug((string) $area->name);
            if ($key !== '') {
                $options[$key] = ucfirst((string) $area->name);
            }
        }

        return $options ?: self::FALLBACK;
    }

    /** Split the stored type value ("ubud;south") into lowercase area keys. */
    public static function parse(?string $value): array
    {
        return array_values(array_unique(array_filter(
            array_map(fn ($part) => strtolower(trim($part)), explode(';', (string) $value)),
            fn ($part) => $part !== ''
        )));
    }

    /** Human readable, comma separated area names for a stored type value. */
    public static function labels(?string $value, array $options): string
    {
        return implode(', ', array_map(fn ($key) => $options[$key] ?? ucfirst($key), self::parse($value)));
    }
}
