<?php

namespace App\Http\Controllers;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TransferOrderController extends Controller
{
    public function show(Request $request)
    {
        $token = Str::random(64);
        $charterToken = Str::random(64);
        $request->session()->put('transfer_tokens.'.$token, true);
        $request->session()->put('transfer_tokens.'.$charterToken, true);

        return response()->view('pages.transfer', ['token' => $token, 'charterToken' => $charterToken, 'transferAreas' => \App\Support\TransferAreas::priced()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'size:64', 'alpha_num'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:100'],
            'mobile' => ['required', 'string', 'max:50'],
            'booking_type' => ['required', Rule::in(['arrival', 'departure', 'charter'])],
            'destination' => ['required', 'string', 'max:2000'],
            'pickup_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'flight_number' => ['nullable', 'string', 'max:50'],
            'arrival_time' => ['nullable', 'date_format:H:i'],
            'passengers' => ['required', 'integer', 'min:1', 'max:99999'],
        ]);
        abort_unless($request->session()->has('transfer_tokens.'.$data['token']), 403);
        $token = hash('sha256', $data['token']);
        unset($data['token']);
        if ($data['booking_type'] === 'charter') {
            $data['flight_number'] = null;
            $data['arrival_time'] = null;
        }

        try {
            DB::table('transfer_orders')->insert(array_merge($data, [
                'request_token' => $token,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
            $isCharter = $data['booking_type'] === 'charter';
            \App\Support\OrderNotifier::send(($isCharter ? 'New Car Charter Order - ' : 'New Transfer Order - ').$data['name'], $isCharter ? 'New car charter order' : 'New transfer order', [
                'Name' => $data['name'],
                'Email' => $data['email'],
                'Mobile' => $data['mobile'],
                'Type' => $data['booking_type'],
                ($isCharter ? 'Pickup location and planned destinations' : 'Destination') => $data['destination'],
                'Pickup date' => $data['pickup_date'],
                'Flight number' => $data['flight_number'] ?? null,
                'Arrival time' => $data['arrival_time'] ?? null,
                'Passengers' => $data['passengers'],
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            if (!DB::table('transfer_orders')->where('request_token', $token)->exists()) {
                throw $exception;
            }
        }

        $bookingType = DB::table('transfer_orders')->where('request_token', $token)->value('booking_type');

        return redirect()->route('transfer.confirmation')
            ->with('transfer_received', true)
            ->with('transfer_booking_type', $bookingType);
    }

    public function confirmation(Request $request)
    {
        abort_unless($request->session()->has('transfer_received'), 404);

        return response()->view('pages.transfer-confirmation')
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'perPage' => ['nullable', 'integer', 'in:10,20,25,50,100'],
        ]);
        $search = trim($filters['q'] ?? '');
        $perPage = (int) ($filters['perPage'] ?? 20);
        $orders = DB::table('transfer_orders')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                foreach (['name', 'email', 'mobile', 'booking_type', 'destination', 'flight_number'] as $column) {
                    $query->orWhere($column, 'like', '%'.$search.'%');
                }
            }))
            ->orderByDesc('id')->paginate($perPage)->withQueryString();

        return response()->view('admin.pages.transfer-orders', compact('orders', 'search', 'perPage'))
            ->header('Cache-Control', 'private, no-store');
    }
}
