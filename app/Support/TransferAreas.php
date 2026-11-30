<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TransferAreas
{
    /** Travel areas that have a one-way or return transfer price (USD base price). */
    public static function priced(): Collection
    {
        if (! Schema::hasTable('travel_area')
            || ! Schema::hasColumn('travel_area', 'trf_oneway')
            || ! Schema::hasColumn('travel_area', 'trf_return')) {
            return collect();
        }

        return DB::table('travel_area')
            ->where(fn ($query) => $query->where('trf_oneway', '>', 0)->orWhere('trf_return', '>', 0))
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'trf_oneway', 'trf_return']);
    }
}
