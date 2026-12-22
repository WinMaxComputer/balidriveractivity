<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Transport;
use App\Models\TourPackage;
use App\Models\Package;
use App\Models\Artikel;
use App\Models\Gallery;
use App\Models\Rate;
use App\Models\Review;
use App\Support\ProductItinerary;
use App\Support\PlaceProducts;
use App\Support\DestinationAreas;
use App\Support\WishlistItems;
use Stevebauman\Location\Facades\Location;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class bookingController extends Controller
{
    //

    private function tourCategoryIndex(string $locale): array
    {
        $tagIndex = [];
        $tagMap = [];
        foreach (DB::table('products')->where('lang', $locale)->where('is_visible', true)->get(['id', 'meta_keyword']) as $row) {
            foreach (preg_split('/[,;]+/', (string) $row->meta_keyword, -1, PREG_SPLIT_NO_EMPTY) as $rawTag) {
                $label = trim($rawTag);
                if ($label === '') {
                    continue;
                }
                $key = mb_strtolower($label);
                $tagIndex[$key] ??= $label;
                $tagMap[$key][] = $row->id;
            }
        }

        return [collect($tagIndex)->sort()->values()->all(), $tagMap];
    }

    public function tour(Request $request){
        $perPage = $request->query('per_page', 500);
        $defaultLocale = app()->getLocale();
        $searchTerm = trim((string) $request->query('destination', ''));
        $destinationCodes = collect();
        $activityCodes = collect();

        if ($searchTerm !== '') {
            $destinationCodes = DB::table('destinations')
                ->where('lang', $defaultLocale)
                ->where('name', 'like', '%' . $searchTerm . '%')
                ->pluck('code');
            $activityCodes = DB::table('activities')
                ->where('lang', $defaultLocale)
                ->where('name', 'like', '%' . $searchTerm . '%')
                ->pluck('code');
        }

        $matchesCodes = function ($query, $column, $codes) {
            foreach ($codes as $code) {
                $query->orWhere($column, 'like', $code . ';%')
                    ->orWhere($column, 'like', '%;' . $code . ';%');
            }
        };

        $productQuery = DB::table('products')->where('lang', $defaultLocale)->where('is_visible', true);

        [$availableTags, $tagMap] = $this->tourCategoryIndex($defaultLocale);
        $activeTag = trim((string) $request->query('tag', ''));
        if ($activeTag !== '') {
            $productQuery->whereIn('id', $tagMap[mb_strtolower($activeTag)] ?? [0]);
        }
        $tourQuery = TourPackage::join('tour_fotos', 'tour_fotos.code', 'tour_packages.code')
            ->where('tour_packages.lang', $defaultLocale)
            ->select('tour_packages.*', 'tour_fotos.foto');

        if ($searchTerm !== '') {
            $productQuery->where(function ($query) use ($searchTerm, $destinationCodes, $activityCodes, $matchesCodes) {
                $query->where('product_name', 'like', '%' . $searchTerm . '%')
                    ->orWhere('product_des', 'like', '%' . $searchTerm . '%')
                    ->orWhere(function ($codeQuery) use ($destinationCodes, $matchesCodes) {
                        $matchesCodes($codeQuery, 'dst_type', $destinationCodes);
                    })
                    ->orWhere(function ($codeQuery) use ($activityCodes, $matchesCodes) {
                        $matchesCodes($codeQuery, 'parent_type', $activityCodes);
                    });
            });

            $tourQuery->where(function ($query) use ($searchTerm, $destinationCodes, $activityCodes, $matchesCodes) {
                $query->where('tour_packages.tour_name', 'like', '%' . $searchTerm . '%')
                    ->orWhere('tour_packages.itinerary', 'like', '%' . $searchTerm . '%')
                    ->orWhere(function ($codeQuery) use ($destinationCodes, $matchesCodes) {
                        $matchesCodes($codeQuery, 'tour_packages.destination', $destinationCodes);
                    })
                    ->orWhere(function ($codeQuery) use ($activityCodes, $matchesCodes) {
                        $matchesCodes($codeQuery, 'tour_packages.activity', $activityCodes);
                    });
            });
        }

        $products = $productQuery->orderBy('id', 'desc')->paginate($perPage)->withQueryString();
        $tur = $tourQuery->get();
        $activities = DB::table('activities')->where('lang', $defaultLocale)
                    ->join('activity_fotos', 'activity_fotos.code', 'activities.code')
                    ->select('activities.*', 'activity_fotos.foto')
                    ->get();
        $ratings = Review::ratingSummaries($products->getCollection()->pluck('code')->merge($tur->pluck('code')));
        $areaOptions = DestinationAreas::options();
        $productAreas = PlaceProducts::areaKeysByProduct($products->getCollection());
        $usedAreas = collect($productAreas)->flatten()->unique();
        $areaOptions = array_intersect_key($areaOptions, $usedAreas->flip()->all());
        // $products = DB::table('products')->orderBy('id', 'desc')->get();
        return $this->wishlistView('pages.tour', [
            'tour' => $tur,
            'activities' => $activities,
            'product' => $products,
            'searchTerm' => $searchTerm,
            'ratings' => $ratings,
            'availableTags' => $availableTags,
            'activeTag' => $activeTag,
            'areaOptions' => $areaOptions,
            'productAreas' => $productAreas,
            'wishlistProductCodes' => WishlistItems::codesFor(auth()->id(), 'product', $products->getCollection()->pluck('code')),
        ]);
    }
    public function mix(Request $request){
        $perPage = $request->query('per_page', 6);
        $defaultLocale = app()->getLocale();
        $products = DB::table('products')->where('lang', $defaultLocale)->where('is_visible', true)->orderBy('id', 'desc')->paginate($perPage);
        $tur = TourPackage::join('tour_fotos', 'tour_fotos.code', 'tour_packages.code')
                    ->where('tour_packages.lang', $defaultLocale)
                    ->select('tour_packages.*', 'tour_fotos.foto')
                    ->get();
        $activities = DB::table('activities')->where('lang', $defaultLocale)
                    ->join('activity_fotos', 'activity_fotos.code', 'activities.code')
                    ->select('activities.*', 'activity_fotos.foto')
                    ->get();
        // $products = DB::table('products')->orderBy('id', 'desc')->get();
        return $this->wishlistView('pages.mix', [
            'tour' => $tur,
            'activities' => $activities,
            'product' => $products,
            'wishlistProductCodes' => WishlistItems::codesFor(auth()->id(), 'product', $products->getCollection()->pluck('code')),
        ]);
    }

    public function hotel(){
        $defaultLocale = app()->getLocale();
        $hotel = Booking::join('room_fotos', 'room_fotos.code', 'bookings.code')
                        ->where('bookings.lang', $defaultLocale)
                        ->select('bookings.*', 'room_fotos.foto')
                        ->get();
        $date = Carbon::now()->format('Y-m-d');
        $rate = DB::table('rates')->where('tgl', $date)->get();
        $fasilitas = Facility::all();
        return view('pages.hotel',['hotels' => $hotel, 'rate' => $rate, 'fasilitas' => $fasilitas] );
    }

    

    public function home(){

        $defaultLocale = app()->getLocale();
        $date = Carbon::now()->format('Y-m-d');
        $fasilitas = Facility::all();
        $transport = Transport::where('transports.lang', $defaultLocale)->get();
        $featuredDestination = DB::table('destinations')
            ->leftJoin('destination_fotos', 'destination_fotos.code', 'destinations.code')
            ->where('destinations.lang', $defaultLocale)
            ->where('destinations.is_home_featured', true)
            ->select('destinations.*', 'destination_fotos.foto')
            ->first();
        $detinasi = DB::table('destinations')
            ->leftJoin('destination_fotos', 'destination_fotos.code', 'destinations.code')
            ->where('destinations.lang', $defaultLocale)
            ->where('destinations.show_on_home', true)
            ->where('destinations.is_home_featured', false)
            ->orderBy('destinations.name')
            ->select('destinations.*', 'destination_fotos.foto')
            ->limit(4)
            ->get();
        $tur = TourPackage::join('tour_fotos', 'tour_fotos.code', 'tour_packages.code')
                        ->where('tour_packages.lang', $defaultLocale)
                        ->select('tour_packages.*', 'tour_fotos.foto')
                        ->take(3)
                        ->get();
        $paket = Package::where('lang', $defaultLocale)->take(3)->get();
        $artikel = Artikel::where('lang', $defaultLocale)->get();
        $galeri = Gallery::where('lang', $defaultLocale)->take(3)->get();
        $product = DB::table('products')->where('lang', $defaultLocale)->where('is_visible', true)->orderBy('id', 'desc')->take(6)->get();
        $activities = DB::table('activities')
                        ->leftJoin('activity_fotos', 'activity_fotos.code', 'activities.code')
                        ->where('activities.lang', $defaultLocale)
                        ->select('activities.*', 'activity_fotos.foto')
                        ->get();
        $travelGuides = DB::table('travel_guides')->where('lang', $defaultLocale)
                        ->orderByDesc('created_at')->take(8)->get();
        $ratings = Review::ratingSummaries($product->pluck('code')->merge($tur->pluck('code')));
        $wishlistProductCodes = WishlistItems::codesFor(auth()->id(), 'product', $product->pluck('code'));
        $wishlistDestinationCodes = WishlistItems::codesFor(
            auth()->id(),
            'destination',
            $detinasi->pluck('code')->push($featuredDestination->code ?? null)
        );
        // var_dump($kamar[0]->foto);

        return $this->wishlistView('pages.home',[
            'transport' => $transport,
            'destination' => $detinasi,
            'featuredDestination' => $featuredDestination,
            'tour' => $tur,
            'paket' => $paket,
            'artikel' => $artikel,
            'galeri'  => $galeri,
            'fasilitas' => $fasilitas,
            'product' => $product,
            'activities' => $activities,
            'travelGuides' => $travelGuides,
            'ratings' => $ratings,
            'wishlistProductCodes' => $wishlistProductCodes,
            'wishlistDestinationCodes' => $wishlistDestinationCodes,
            ] );
    }

    public function getLoc(Request $request){
        $ip = $request->ip(); // Dynamic IP address */
        // $ip = '162.159.24.227'; /* Static IP address */
        $currentUserInfo = Location::get($ip);
        // return view('pages.service', compact('currentUserInfo'));
        return $currentUserInfo;
    }

    public function destination()
    {
        $defaultLocale = app()->getLocale();
        $destination = DB::table('destinations')->where('lang', $defaultLocale)
                        ->join('destination_fotos', 'destination_fotos.code', 'destinations.code')
                        ->select('destinations.*', 'destination_fotos.foto')
                        ->get();
        $types = $destination->flatMap(fn ($row) => \App\Support\DestinationAreas::parse($row->type))->unique()->all();
        $areas = DB::table('travel_area')->orderBy('id')->get()->map(function ($area) use ($types) {
            $candidates = array_filter([Str::slug((string) $area->name), strtolower((string) ($area->code ?? ''))]);
            $area->key = collect($candidates)->first(fn ($candidate) => in_array($candidate, $types, true)) ?? reset($candidates);

            return $area;
        })->filter(fn ($area) => $area->key)->values();
        $areaNames = $areas->pluck('name', 'key');

        return $this->wishlistView('pages.destinations', [
            'destination' => $destination,
            'areas' => $areas,
            'areaNames' => $areaNames,
            'wishlistDestinationCodes' => WishlistItems::codesFor(auth()->id(), 'destination', $destination->pluck('code')),
        ]);
    }

    public function destinationDetail($slug){
        $destinationDetail = DB::table('destinations')->where('destinations.slug', $slug)
                        ->where('destinations.lang', app()->getLocale())
                        ->join('destination_fotos', 'destination_fotos.code', 'destinations.code')
                        ->select('destinations.*', 'destination_fotos.foto')
                        ->get();
        abort_if($destinationDetail->isEmpty(), 404);
        $destinationTranslations = DB::table('destinations')->where('code', $destinationDetail[0]->code)
            ->whereNotNull('slug')->where('slug', '!=', '')
            ->get(['lang', 'slug']);
                        // dd($destinationDetail);
        ['itinerary' => $itineraryProducts, 'area' => $areaProducts] = \App\Support\PlaceProducts::forPlace('destination', $destinationDetail[0], app()->getLocale());
        $ratings = Review::ratingSummaries($itineraryProducts->pluck('code')->merge($areaProducts->pluck('code')));
        $areaNames = collect(\App\Support\DestinationAreas::options());
        $wishlistDestinationCodes = WishlistItems::codesFor(auth()->id(), 'destination', [$destinationDetail[0]->code]);
        $wishlistProductCodes = WishlistItems::codesFor(
            auth()->id(),
            'product',
            $itineraryProducts->pluck('code')->merge($areaProducts->pluck('code'))
        );

        return $this->wishlistView('pages.destination-detail', compact('destinationDetail', 'destinationTranslations', 'itineraryProducts', 'areaProducts', 'ratings', 'areaNames', 'wishlistDestinationCodes', 'wishlistProductCodes'));
    }

    public function activity()
    {
        $defaultLocale = app()->getLocale();
        $activity = DB::table('activities')->where('lang', $defaultLocale)
                    ->join('activity_fotos', 'activity_fotos.code', 'activities.code')
                    ->select('activities.*', 'activity_fotos.foto')
                    ->get();
        return view('pages.activity', compact('activity'));
    }

    public function activityDetail($slug){
        $activityDetail = DB::table('activities')->where('slug', $slug)
                    ->where('activities.lang', app()->getLocale())
                    ->join('activity_fotos', 'activity_fotos.code', 'activities.code')
                    ->select('activities.*', 'activity_fotos.foto')
                    ->get();
        abort_if($activityDetail->isEmpty(), 404);
        $activityTranslations = DB::table('activities')->where('code', $activityDetail[0]->code)
            ->whereNotNull('slug')->where('slug', '!=', '')
            ->get(['lang', 'slug']);
        ['itinerary' => $itineraryProducts, 'area' => $areaProducts] = \App\Support\PlaceProducts::forPlace('activity', $activityDetail[0], app()->getLocale());
        $country = DB::table('countries')->get();
        return view('pages.activity-detail', [
            'activityDetail' => $activityDetail,
            'activityTranslations' => $activityTranslations,
            'itineraryProducts' => $itineraryProducts,
            'areaProducts' => $areaProducts,
            'ratings' => Review::ratingSummaries($itineraryProducts->pluck('code')->merge($areaProducts->pluck('code'))),
            'country' => $country,
        ]);
    }

    public function tourDetail(Request $request, $slug){

        if ($request->routeIs('tour_reviews.form')) {
            $tour = DB::table('tour_packages')->where('slug', $slug)->first();
            abort_unless($tour, 404);
            $this->reviewReservation($request->query(), $tour->code);
            app()->setLocale($tour->lang ?: app()->getLocale());

            return $this->reviewFormResponse($tour->tour_name, false);
        }

        $tur = DB::table('tour_packages')->where('tour_packages.slug', $slug)
                        ->when($request->routeIs('tour_packages.detail'), fn ($query) => $query->where('tour_packages.lang', app()->getLocale()))
                        ->join('tour_fotos', 'tour_fotos.code', 'tour_packages.code')
                        ->select('tour_packages.*', 'tour_fotos.foto')
                        ->get();
        abort_if($tur->isEmpty(), 404);
        $tour = $tur->first();
        $defaultLocale = $tour->lang;
        app()->setLocale($defaultLocale);
        $destinasi = DB::table('destinations')->join('destination_fotos', 'destination_fotos.code', 'destinations.code')
                        ->where('lang', $defaultLocale)
                        ->select('destinations.*', 'destination_fotos.foto')
                        ->get();
        $activity = DB::table('activities')->where('lang', $defaultLocale)
                        ->join('activity_fotos', 'activity_fotos.code', 'activities.code')
                        ->select('activities.*', 'activity_fotos.foto')
                        ->get();
                        // dd($tur);
        $reviews = Review::where('product_code', $tour->code)
            ->where('status', 'active')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();
        $response = response()->view('pages.tour-detail', [
            'tourDetail' => $tur,
            'destinasi' => $destinasi,
            'activities' => $activity,
            'reviews' => $reviews,
            'ratings' => Review::ratingSummaries([$tour->code]),
        ]);
        return $response;
    }

    private function reviewReservation(array $input, $serviceCode)
    {
        $data = Validator::make($input, [
            'email' => ['required', 'string', 'email', 'max:255'],
            'booking' => ['required', 'string', 'max:255'],
        ])->validate();

        $reservation = DB::table('reservations')
            ->where('no_reservasi', $data['booking'])
            ->where('guest_email', $data['email'])
            ->where('code_service', $serviceCode)
            ->first();

        abort_unless($reservation, 403, 'The review link is not valid for this booking.');

        return $reservation;
    }

    public function tourReviewStore(Request $request, $slug)
    {
        $tour = DB::table('tour_packages')->where('slug', $slug)->first();
        abort_unless($tour, 404);
        return $this->storeVerifiedReview($request, $tour->code);
    }

    public function productReviewStore(Request $request, $slug)
    {
        $product = DB::table('products')->where('slug', $slug)->first();
        abort_unless($product, 404);
        return $this->storeVerifiedReview($request, $product->code);
    }

    private function storeVerifiedReview(Request $request, $serviceCode)
    {
        $reservation = $this->reviewReservation($request->query(), $serviceCode);
        $validator = Validator::make($request->only('rating', 'comment'), [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'max:2000'],
        ]);
        if ($validator->fails()) {
            return redirect()->to($request->fullUrl())
                ->withErrors($validator)
                ->withInput($request->only('rating', 'comment'));
        }
        $data = $validator->validated();

        Review::create([
            'booking_id' => $reservation->no_reservasi,
            'product_code' => $serviceCode,
            'guest_name' => $reservation->guest_name,
            'guest_email' => $reservation->guest_email,
            'comments' => $data['comment'],
            'star_rating' => $data['rating'],
            'status' => 'active',
        ]);

        return redirect()->to($request->fullUrl())
            ->with('tour_review_success', 'Thank you for your review.');
    }

    public function participantReviewForm(Request $request, $order, $type, $slug)
    {
        [, $service] = $this->participantReviewContext($order, $type, $slug);
        app()->setLocale($service->lang ?: app()->getLocale());

        return $this->reviewFormResponse($type === 'tour' ? $service->tour_name : $service->product_name, true);
    }

    public function participantReviewStore(Request $request, $order, $type, $slug)
    {
        [$reservation, $service] = $this->participantReviewContext($order, $type, $slug);
        $validator = Validator::make($request->only('name', 'rating', 'comment'), [
            'name' => ['required', 'string', 'max:255'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'max:2000'],
        ]);
        if ($validator->fails()) {
            return redirect()->to($request->fullUrl())
                ->withErrors($validator)
                ->withInput($request->only('name', 'rating', 'comment'));
        }
        $data = $validator->validated();

        Review::create([
            'booking_id' => $reservation->no_reservasi,
            'product_code' => $service->code,
            'guest_name' => $data['name'],
            'guest_email' => '',
            'comments' => $data['comment'],
            'star_rating' => $data['rating'],
            'status' => 'active',
        ]);

        return redirect()->to($request->fullUrl())
            ->with('tour_review_success', 'Thank you for your review.');
    }

    private function participantReviewContext($order, $type, $slug): array
    {
        $reservation = DB::table('reservations')->where('id', $order)->first();
        abort_unless($reservation && is_string($reservation->no_reservasi) && trim($reservation->no_reservasi) !== '', 404);
        $table = $type === 'tour' ? 'tour_packages' : 'products';
        $service = DB::table($table)->where('slug', $slug)->where('code', $reservation->code_service)->first();
        abort_unless($service, 404);

        return [$reservation, $service];
    }

    private function reviewFormResponse(string $serviceName, bool $askName)
    {
        return response()->view('pages.review-form', compact('serviceName', 'askName'))
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'private, no-store');
    }

    public function tourReviewLinkForm(Request $request, $slug)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $tour = DB::table('tour_packages')->where('slug', $slug)->first();
        abort_unless($tour, 404);
        return response()->view('admin.pages.tour-review-link', ['tour' => $tour])
            ->header('Cache-Control', 'private, no-store');
    }

    public function tourReviewLinkCreate(Request $request, $slug)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $tour = DB::table('tour_packages')->where('slug', $slug)->first();
        abort_unless($tour, 404);
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'booking' => ['required', 'string', 'max:255'],
        ]);
        $reservation = DB::table('reservations')
            ->where('no_reservasi', $data['booking'])
            ->where('guest_email', $data['email'])
            ->where('code_service', $tour->code)
            ->exists();
        if (!$reservation) {
            throw ValidationException::withMessages([
                'booking' => 'No booking matches this email, booking number and tour.',
            ]);
        }

        $link = URL::temporarySignedRoute('tour_reviews.form', now()->addDays(30), [
            'slug' => $slug,
            'email' => $data['email'],
            'booking' => $data['booking'],
        ]);

        return response()->view('admin.pages.tour-review-link', ['tour' => $tour, 'reviewLink' => $link])
            ->header('Cache-Control', 'private, no-store');
    }

    public function mixDetail(Request $request, $slug){

        $defaultLocale = app()->getLocale();
        $product = DB::table('products')->where('slug', $slug)
            ->when($request->routeIs('mix_packages.detail'), fn ($query) => $query
                ->where('lang', app()->getLocale())
                ->where('is_visible', true))
            ->get();
        abort_if($product->isEmpty(), 404);
        $service = $product->first();
        if ($request->routeIs('product_reviews.form')) {
            $this->reviewReservation($request->query(), $service->code);
            app()->setLocale($service->lang ?: app()->getLocale());

            return $this->reviewFormResponse($service->product_name, false);
        }
        $mixTranslations = DB::table('products')->where('code', $service->code)
            ->whereNotNull('slug')->where('slug', '!=', '')
            ->get(['lang', 'slug'])->keyBy('lang');
        app()->setLocale($service->lang ?: app()->getLocale());
        [$availableTags] = $this->tourCategoryIndex(app()->getLocale());
        $reviews = Review::where('product_code', $service->code)
            ->where('status', 'active')->orderByDesc('created_at')->limit(5)->get();
        $recommendedProducts = PlaceProducts::forProduct($service, app()->getLocale());
        $productCodes = $recommendedProducts->pluck('code')->prepend($service->code);
        $wishlistProductCodes = WishlistItems::codesFor(auth()->id(), 'product', $productCodes);
        return $this->wishlistView('pages.mix-detail',[
            'mixDetail' => $product,
            'mixTranslations' => $mixTranslations,
            'itineraryItems' => ProductItinerary::resolve($service->itinerary),
            'reviews' => $reviews,
            'ratings' => Review::ratingSummaries($productCodes),
            'wishlistProductCodes' => $wishlistProductCodes,
            'availableTags' => $availableTags,
            'recommendedProducts' => $recommendedProducts,
        ]);
    }

    public function hotelDetail($slug){

        $defaultLocale = app()->getLocale();
        $code = Booking::where('slug', $slug)->first();
        $hotel = Booking::where('bookings.code', $code->code)->where('bookings.lang', $defaultLocale)
                    ->join('room_fotos', 'room_fotos.code', 'bookings.code')
                    ->select('bookings.*', 'room_fotos.foto')
                    ->get();
        $review = DB::table('review_ratings')->where('product_code', $code->code)->get(); // Review::where('product_code', $code->code)->get();
        $country = DB::table('countries')->get();
        $fasilitas = Facility::all();
        $destinasi = DB::table('destinations')->where('lang', $defaultLocale)
                    ->join('destination_fotos', 'destination_fotos.code', 'destinations.code')
                    ->select('destinations.*', 'destination_fotos.foto')
                    ->inRandomOrder()->limit(6)->get();
        $activities = DB::table('activities')->where('lang', $defaultLocale)
                    ->join('activity_fotos', 'activity_fotos.code', 'activities.code')
                    ->select('activities.*', 'activity_fotos.foto')
                    ->inRandomOrder()->limit(6)->get();
        return view('pages.hotel-detail',[
            'hotelDetail' => $hotel,
            'country' => $country,
            'fasilitas' => $fasilitas,
            'destinasi' => $destinasi,
            'activities' => $activities,
            'review' => $review
            ] );
    }

    public function paketDetail($slug){


    }

    public function galeri(){
        $defaultLocale = app()->getLocale();
        $hotel = Booking::where('bookings.lang', $defaultLocale)->get();
        $galeri = Gallery::where('lang', $defaultLocale)->get();

        return view('pages.galeri',[
            'hotelDetail' => $hotel,
            'galeri' => $galeri
            ] );

    }
    public function transfer(){
        $defaultLocale = app()->getLocale();
        // $hotel = Booking::where('bookings.lang', $defaultLocale)->get();

        return view('pages.transfer', ['transferAreas' => \App\Support\TransferAreas::priced()]);

    }

    public function event(){
        $defaultLocale = app()->getLocale();
        // $code = Gallery::where('slug', $slug)->first();
        $artikel = Artikel::where('lang', $defaultLocale)->get();

        return view('pages.event',[
            'artikel' => $artikel
            ] );
        
    }

    public function exchange($mata){

        $response = Http::get('https://v6.exchangerate-api.com/v6/bcb99ccd6a1020a3868d3632/latest/USD');
        $posts = $response->json();
        Session::put('currency_rate', $posts['conversion_rates'][$mata]);
        // return redirect()->back();
    }

    public function rate(Request $request){
        // $defaultLocale = app()->getLocale();
        // $code = Gallery::where('slug', $slug)->first();
        $cekin = $request->start;
        $cekout = $request->end ;
        $dateRange = CarbonPeriod::create($cekin, $cekout);

        $rate = Rate::where('tgl', $request->date)->where('kode_kamar', $request->code)->get();

        // $users = DB::select("SELECT *
        // FROM room_nomors
        // WHERE room_no NOT IN
        //     (SELECT no_room
        //      FROM reservation_room_detail WHERE status !='cekout' AND tgl BETWEEN '$request->start' AND '$request->end')
        // AND unit_code='$request->code';");
        $stok = $rate['0']->stok;

        $users = DB::table("room_nomors")->select('*')
        ->whereNOTIn('room_no',function($query) use ($request){
            $query->select('no_room')
                    ->from('reservation_room_detail')
                    ->where('tgl', $request->date)
                    // ->where('status', '!=', 'cekin')
                    ->where('status', '!=', 'cekout');
                    
        })
        ->where('unit_code', $request->code)
        ->get();
        $no_kamar = $users['0']->room_no ;

        $kamar = count($users);
        if($stok == $kamar){
            // echo "stok : ".$stok ;
        }else{
            // echo "kamar : ".$kamar ;
        }


        return response()->json([$rate, $users]);
        
    }

    // public function cekAllotment(Request $request){
    //     // $defaultLocale = app()->getLocale();
    //     // $code = Gallery::where('slug', $slug)->first();
    //     $stok = Rate::where('tgl', $request->date)->where('kode_kamar', $request->code)->get();

    //     // return view('pages.event',[
    //     //     'artikel' => $rate
    //     //     ] );
    //     return response()->json($stok);
        
    // }

    public function bookDetail($id){

        $detail = DB::table('reservations')->where('id', $id)->get();
        return view('pages.det_res',[
            'detail' => $detail
            ] );
    }

    public function reviewstore(Request $request){

        abort_if(DB::table('tour_packages')->where('code', $request->product_code)->exists()
            || DB::table('products')->where('code', $request->product_code)->exists(), 403);
        $post = Review::create([
            'booking_id' => $request->booking_id,
            'product_code' => $request->product_code,
            'comments' => $request->comment,
            'user_rating' => $request->rating,
            'guest_name' => $request->name,
            'guest_email' => $request->email,
            'star_rating' => $request->rating,
            'status' => 'active',
        ]);

        return redirect()->back()->with('flash_msg_success','Thank You, Your review has been submitted Successfully,');
    }

    public function getProduct(Request $request){
        $code = $request->code;
        $data = DB::table('products')->where('code', $code)->first();
        
        return response()->json(['data' => $data ]);

    }

    private function wishlistView(string $view, array $data)
    {
        $response = response()->view($view, $data);
        if (auth()->check()) {
            $response->header('Cache-Control', 'private, no-store');
        }

        return $response;
    }

}
