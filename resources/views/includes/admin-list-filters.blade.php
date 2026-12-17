<form action="{{ $filterAction }}" method="GET" class="products-filters">
  <div class="products-search-field">
    <label for="list-search">{{ $searchLabel }}</label>
    <input id="list-search" type="search" name="q" class="form-control" value="{{ $search }}" placeholder="{{ $searchPlaceholder }}">
  </div>
  @if (isset($language))
    <div class="products-page-size">
      <label for="list-language">Language</label>
      <select id="list-language" name="lang" class="form-control">
        <option value="">All languages</option>
        <option value="en" @selected($language === 'en')>English</option>
        <option value="id" @selected($language === 'id')>Indonesia</option>
      </select>
    </div>
  @endif
  <div class="products-page-size">
    <label for="list-per-page">{{ $perPageLabel ?? 'Per page' }}</label>
    <select id="list-per-page" name="perPage" class="form-control" onchange="this.form.submit()">
      @foreach ($pageSizes ?? [10, 25, 50, 100] as $size)
        <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
      @endforeach
    </select>
  </div>
  <div class="products-filter-actions">
    <button type="submit" class="btn btn-primary">Search</button>
    <a href="{{ $filterAction }}" class="btn products-clear">Clear</a>
  </div>
</form>
