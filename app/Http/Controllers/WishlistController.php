<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WishlistController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['product', 'destination'])],
            'code' => ['required', 'string', 'max:100'],
        ]);

        $targetQuery = DB::table($data['type'] === 'product' ? 'products' : 'destinations')
            ->where('code', $data['code'])
            ->where('lang', app()->getLocale())
            ->whereNotNull('slug')
            ->where('slug', '!=', '');
        if ($data['type'] === 'product') {
            $targetQuery->where('is_visible', true);
        }
        abort_unless($targetQuery->exists(), 404);

        DB::table('wishlist_items')->insertOrIgnore([
            'user_id' => $request->user()->id,
            'item_type' => $data['type'],
            'item_code' => $data['code'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back();
    }

    public function destroy(Request $request, string $type, string $code)
    {
        abort_unless(in_array($type, ['product', 'destination'], true), 404);

        DB::table('wishlist_items')
            ->where('user_id', $request->user()->id)
            ->where('item_type', $type)
            ->where('item_code', $code)
            ->delete();

        return back();
    }
}
