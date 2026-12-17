<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class WishlistItems
{
    public static function codesFor(int|string|null $userId, string $type, iterable $codes): array
    {
        $codes = collect($codes)
            ->filter(fn ($code) => is_string($code) && $code !== '')
            ->unique()
            ->values();

        if (!$userId || $codes->isEmpty()) {
            return [];
        }

        return DB::table('wishlist_items')
            ->where('user_id', $userId)
            ->where('item_type', $type)
            ->whereIn('item_code', $codes)
            ->pluck('item_code')
            ->all();
    }
}
