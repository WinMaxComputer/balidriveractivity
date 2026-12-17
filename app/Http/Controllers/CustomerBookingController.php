<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class CustomerBookingController extends Controller
{
    public function track()
    {
        return $this->privateView('pages.track-booking');
    }

    public function lookup(Request $request)
    {
        $data = $request->validate([
            'booking' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
        ]);
        $booking = DB::table('reservations')->where('no_reservasi', $data['booking'])
            ->whereRaw('LOWER(guest_email) = ?', [mb_strtolower($data['email'])])->first();

        if (!$booking) {
            return back()->withErrors(['booking' => 'No booking matches that number and email.'])
                ->withInput($request->only('booking', 'email'));
        }

        return $this->privateView('pages.track-booking', [
            'bookings' => collect([$booking]),
            'serviceNames' => $this->serviceNames(collect([$booking])),
        ]);
    }

    public function dashboard(Request $request)
    {
        abort_unless($request->user()->email_verified_at, 403, 'Verify your email before viewing your bookings.');

        $bookings = DB::table('reservations')
            ->whereRaw('LOWER(guest_email) = ?', [mb_strtolower($request->user()->email)])
            ->orderByDesc('id')->paginate(10);
        $wishlistItems = DB::table('wishlist_items')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')->get();
        $productCodes = $wishlistItems->where('item_type', 'product')->pluck('item_code')->unique()->values();
        $destinationCodes = $wishlistItems->where('item_type', 'destination')->pluck('item_code')->unique()->values();
        $wishlistProducts = $productCodes->isEmpty()
            ? collect()
            : DB::table('products')->whereIn('code', $productCodes)
                ->orderByRaw('CASE WHEN lang = ? THEN 0 ELSE 1 END', [app()->getLocale()])
                ->get(['code', 'product_name', 'slug', 'lang', 'is_visible', 'product_foto'])
                ->groupBy('code')->map(fn ($rows) => $rows->first());
        $wishlistDestinations = $destinationCodes->isEmpty()
            ? collect()
            : DB::table('destinations')
                ->leftJoin('destination_fotos', 'destination_fotos.code', '=', 'destinations.code')
                ->whereIn('destinations.code', $destinationCodes)
                ->orderByRaw('CASE WHEN destinations.lang = ? THEN 0 ELSE 1 END', [app()->getLocale()])
                ->get(['destinations.code', 'destinations.name', 'destinations.slug', 'destinations.lang', 'destination_fotos.foto'])
                ->groupBy('code')->map(fn ($rows) => $rows->first());

        return $this->privateView('pages.customer-dashboard', [
            'bookings' => $bookings,
            'serviceNames' => $this->serviceNames($bookings->getCollection()),
            'servicePhotos' => $this->servicePhotos($bookings->getCollection()),
            'wishlistItems' => $wishlistItems,
            'wishlistProducts' => $wishlistProducts,
            'wishlistDestinations' => $wishlistDestinations,
        ]);
    }

    private function servicePhotos(Collection $bookings): array
    {
        $codes = $bookings->pluck('code_service')->filter()->unique()->values();
        if ($codes->isEmpty()) {
            return [];
        }

        $tourCodes = DB::table('tour_packages')->whereIn('code', $codes)->pluck('code')->unique();
        $products = DB::table('products')->whereIn('code', $codes)
            ->orderByRaw('CASE WHEN lang = ? THEN 0 ELSE 1 END', [app()->getLocale()])
            ->get(['code', 'product_foto'])->groupBy('code');
        $photos = [];

        foreach ($products as $code => $rows) {
            if (!$tourCodes->contains($code)) {
                $photo = collect(explode(';', $rows->first()->product_foto ?? ''))->map(fn ($name) => trim($name))->first(fn ($name) => $name !== '');
                if ($photo !== null) {
                    $photos[$code] = mediaPhotoUrl('products', $photo);
                }
            }
        }

        foreach (DB::table('tour_fotos')->whereIn('code', $tourCodes)->get(['code', 'foto']) as $tour) {
            if (!$products->has($tour->code)) {
                $photo = collect(explode(';', $tour->foto ?? ''))->map(fn ($name) => trim($name))->first(fn ($name) => $name !== '');
                if ($photo !== null) {
                    $photos[$tour->code] = asset('assets/img/tour/'.$photo);
                }
            }
        }

        return $photos;
    }

    private function serviceNames(Collection $bookings): array
    {
        $codes = $bookings->pluck('code_service')->filter()->unique()->values();
        $names = [];
        foreach (DB::table('tour_packages')->whereIn('code', $codes)->get(['code', 'tour_name']) as $tour) {
            $names[$tour->code] = $names[$tour->code] ?? $tour->tour_name;
        }
        $tourCodes = array_fill_keys(array_keys($names), true);
        foreach (DB::table('products')->whereIn('code', $codes)->get(['code', 'product_name']) as $product) {
            $names[$product->code] = isset($tourCodes[$product->code])
                ? $product->code : ($names[$product->code] ?? $product->product_name);
        }
        return $names;
    }

    private function privateView(string $view, array $data = [])
    {
        return response()->view($view, $data)
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
