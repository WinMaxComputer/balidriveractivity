<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TransferAreaController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeAdmin();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'perPage' => ['nullable', 'integer', 'in:10,25,50,100'],
        ]);
        $search = trim($filters['q'] ?? '');
        $perPage = (int) ($filters['perPage'] ?? 25);
        $areas = DB::table('travel_area')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%');
            }))
            ->orderBy('name')->orderBy('id')->paginate($perPage)->withQueryString();

        return view('admin.pages.transfer-areas', compact('areas', 'search', 'perPage'));
    }

    public function create()
    {
        $this->authorizeAdmin();

        return view('admin.pages.transfer-area_add', ['area' => null, 'idrRate' => $this->idrRate()]);
    }

    public function edit(int $id)
    {
        $this->authorizeAdmin();
        $area = DB::table('travel_area')->where('id', $id)->first();
        abort_unless($area, 404);

        $idrRate = $this->idrRate();

        return view('admin.pages.transfer-area_add', compact('area', 'idrRate'));
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();
        $id = $request->validate(['id' => ['nullable', 'integer', Rule::exists('travel_area', 'id')]])['id'] ?? null;
        $current = $id ? DB::table('travel_area')->where('id', $id)->first() : null;

        $request->merge([
            'name' => is_string($request->input('name')) ? trim($request->input('name')) : $request->input('name'),
            'trf_oneway' => $request->input('trf_oneway') === '' ? 0 : $request->input('trf_oneway'),
            'trf_return' => $request->input('trf_return') === '' ? 0 : $request->input('trf_return'),
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('travel_area', 'name')->ignore($id)],
            'trf_oneway' => ['required', 'numeric', 'min:0', 'max:999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
            'trf_return' => ['required', 'numeric', 'min:0', 'max:999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
        ]);

        $attributes = ['name' => $data['name'], 'trf_oneway' => $data['trf_oneway'], 'trf_return' => $data['trf_return']];
        if ($current) {
            DB::table('travel_area')->where('id', $id)->update($attributes);
        } else {
            $code = strtolower($data['name']);
            if (DB::table('travel_area')->where('code', $code)->exists()) {
                return back()->withInput()->withErrors(['name' => 'An area with this code already exists.']);
            }
            DB::table('travel_area')->insert($attributes + ['code' => $code]);
        }

        return redirect()->route('pages.transfer-areas')->with('success', 'Transfer area saved successfully.');
    }

    private function idrRate(): ?float
    {
        return \Illuminate\Support\Facades\Cache::remember('usd_idr_rate', 3600, function () {
            try {
                $response = \Illuminate\Support\Facades\Http::timeout(5)->get('https://v6.exchangerate-api.com/v6/bcb99ccd6a1020a3868d3632/latest/USD');
                $rate = $response->successful() ? $response->json('conversion_rates.IDR') : null;

                return is_numeric($rate) && $rate > 0 ? (float) $rate : null;
            } catch (\Throwable $e) {
                return null;
            }
        });
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
    }
}
