@extends('layouts.app', ['page' => __('Mix Tours'), 'pageSlug' => 'mix-tours'])

@section('content')
<div class="row">
  <div class="col-md-12">
    <div class="card ">
      <div class="card-header">
        <h4 class="card-title">Products</h4>
        <a href="/products-add" class="btn btn-fill btn-primary">Add</a>
      </div>
      <div class="card-body">
        <form id="productsSearch" method="GET" action="{{ route('pages.products', 'cari') }}" class="form-inline">
          <div class="form-group">
            <input type="text" name="q" class="form-control" aria-label="Search by code or name" placeholder="Search by code or name" value="{{ $search }}">
            <button type="submit" class="btn btn-primary ml-2">Search</button>
            <a href="{{ route('pages.products', 'all') }}" class="btn btn-secondary ml-2">Clear</a>
          </div>
        
          <div class="form-group">
            <label for="perPage">Product codes per page:</label>
            <select name="perPage" id="perPage" class="form-control" onchange="this.form.submit()">
              @foreach ([10, 25, 50, 100] as $size)
                <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
              @endforeach
            </select>
          </div>
        </form>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table tablesorter " id="">
            <thead class=" text-primary">
              <tr>
                <th class="text-center">Code</th>
                <th>Name</th>
                <th>Aktivity</th>
                <th>Price</th>
                <th>Desc</th>
                <th>Lang</th>
                <th class="text-center">Action</th>
              </tr>
            </thead>
            @forelse ($products as $versions)
            <tbody>
              <tr class="table-active">
                <th scope="rowgroup" colspan="7">Code: {{ $versions->first()->group_code ?: 'No code' }}</th>
              </tr>
            @foreach ($versions as $tur)
              <tr>
                <td>{{$tur->code}}</td>
                <td>{{$tur->product_name}}</td>
                <td>
                  @foreach ($activities->where('lang', $tur->lang) as $activity)
                  @php $parentTypes = explode(';', $tur->parent_type ?? ''); @endphp
                    @if (in_array($activity->code, $parentTypes))
                      {{ $activity->name }}<br/>
                    @endif
                  @endforeach
                </td>
                <td>{{$tur->price}}</td>
                <td>{!! substr(mediaContentUrls($tur->product_des), 0, 60) !!}</td>
                <td>{{$tur->lang}}</td>
                <td>
                  <a href="{{ route('products.edit',['product_code' => $tur->id]) }}"><i class="tim-icons icon-pencil"></i></a>
                  <i class="tim-icons icon-trash-simple"></i>
                </td>
              </tr>
            @endforeach
            </tbody>
            @empty
            <tbody><tr><td colspan="7" class="text-center">No products found.</td></tr></tbody>
            @endforelse
          </table>
        </div>
        @if ($pagination->hasPages())
          <div class="d-flex justify-content-center mt-3">{{ $pagination->links('pagination::bootstrap-4') }}</div>
        @endif
      </div>
    </div>
  </div>
  
</div>
@endsection
