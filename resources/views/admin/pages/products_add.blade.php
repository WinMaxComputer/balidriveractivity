@extends('layouts.app', ['page' => __('Add Products'), 'pageSlug' => 'products_add'])

@push('styles')
<style>
  #document-dropzone .dz-preview[draggable="true"] { cursor: grab; }
  #document-dropzone .product-photo-dragging { opacity: 0.45; }
  #document-dropzone .dz-image img { width: 100%; height: 100%; object-fit: cover; }
  #document-dropzone .product-photo-controls { position: relative; z-index: 31; display: flex; align-items: center; justify-content: center; gap: 0.35rem; margin-top: 0.4rem; }
  #document-dropzone .product-photo-position { color: #fff; font-size: 0.75rem; }
  #document-dropzone .product-photo-controls button { min-width: 36px; min-height: 36px; border: 1px solid #777; border-radius: 4px; background: #272b42; color: #fff; cursor: pointer; }
  #document-dropzone .product-photo-controls button:disabled { opacity: 0.45; cursor: default; }
</style>
@endpush

@section('content')
@php
  $storedProductPhotos = array_values(array_filter(explode(';', $productsDetail->product_foto ?? ''), 'strlen'));
  $productPhotos = old('documents_present') ? old('document', []) : $storedProductPhotos;
@endphp
<div class="row">
  <div class="col-md-12">
    <div class="card ">
      <div class="card-header">
        <h4 class="card-title">Products</h4>
        
      </div>
      <div class="card-body">
        @if (\Session::has('success'))
          <div class="alert alert-warning">
              <ul>
                  <li>{!! \Session::get('success') !!}</li>
              </ul>
          </div>
        @endif


      <form id="product-form" action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data">
      @csrf
        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
          </div>
        @endif
        <input type="hidden" name="documents_present" value="1">
        <input type="hidden" name="categories_present" value="1">
        <div class="row">
          <div class="form-group col-lg-6">
            <label>Code</label>
            <input type="hidden" name="id" class="form-control" placeholder="code" value="{{ $productsDetail->id ?? '' }}" >
            @if (isset($productsDetail))
              <input type="text" name="code" class="form-control" placeholder="code" value="{{ old('code', $productsDetail->code) }}" required>
              <small>Translations of the same product share this code.</small>
            @else
              <select name="code" class="form-control" style="background-color: #000; color: #fff;">
                <option value="">Generate a new code automatically</option>
                @foreach ($existingProducts as $code => $products)
                  <option value="{{ $code }}" @selected(old('code') === (string) $code)>{{ $products->first()->product_name }} — {{ $code }} ({{ $products->pluck('lang')->unique()->implode(', ') }})</option>
                @endforeach
              </select>
              <small>Select an existing product only when adding its translation.</small>
            @endif
          </div>
          <div class="form-group col-lg-6">
              <label>Name</label>
              <input type="text" name="product_name" id="product_name" class="form-control" placeholder="product_name" value="{{ old('product_name', $productsDetail->product_name ?? '') }}" required>
          </div>
        </div>
        <div class="row">
          <div class="form-group col-lg-3">
            <label>Fallback price per traveler (USD)</label>
            <input type="number" name="price" id="prodPrice" class="form-control" placeholder="Price" value="{{ old('price', $productsDetail->price ?? '') }}" required>
          </div>
          <div class="form-group col-lg-3">
            <label>Discount 1 traveler (%)</label>
            <input type="number" name="discount_percent" id="prodDiscount1" class="form-control" placeholder="0" min="0" max="90" value="{{ old('discount_percent', $productsDetail->discount_percent ?? 0) }}">
            <small class="text-muted" data-discount-result="prodDiscount1"></small>
          </div>
          <div class="form-group col-lg-3">
            <label>Discount 2–3 travelers (%)</label>
            <input type="number" name="discount_percent_2_3" id="prodDiscount23" class="form-control" placeholder="0" min="0" max="90" value="{{ old('discount_percent_2_3', $productsDetail->discount_percent_2_3 ?? 0) }}">
            <small class="text-muted" data-discount-result="prodDiscount23"></small>
          </div>
          <div class="form-group col-lg-3">
            <label>Discount 4+ travelers (%)</label>
            <input type="number" name="discount_percent_4_plus" id="prodDiscount4" class="form-control" placeholder="0" min="0" max="90" value="{{ old('discount_percent_4_plus', $productsDetail->discount_percent_4_plus ?? 0) }}">
            <small class="text-muted" data-discount-result="prodDiscount4"></small>
          </div>
          <script>
            document.addEventListener('DOMContentLoaded', function () {
              const p = document.getElementById('prodPrice');
              const discounts = Array.from(document.querySelectorAll('[data-discount-result]'));
              const calc = () => {
                const price = parseFloat(p.value) || 0;
                discounts.forEach(function (result) {
                  const input = document.getElementById(result.dataset.discountResult);
                  const pct = Math.min(90, Math.max(0, parseInt(input.value, 10) || 0));
                  result.textContent = price > 0 ? 'Per person: USD ' + (price * (100 - pct) / 100).toFixed(2) : '';
                });
              };
              p.addEventListener('input', calc);
              discounts.forEach(function (result) {
                document.getElementById(result.dataset.discountResult).addEventListener('input', calc);
              });
              calc();
            });
          </script>
        </div>
        @php
          $priceTiers = old('price_tiers', isset($productsDetail) ? \App\Support\ProductPricing::tiers($productsDetail) : []);
          $priceTiers = is_array($priceTiers) ? $priceTiers : [];
        @endphp
        <div class="card card-body">
          <h4>Custom traveler prices</h4>
          <p>Set a price per person and discount for each range. Ranges must not overlap. Leave the maximum empty for an unlimited final range. Other traveler counts use the fallback price and discounts above. Ranges are shared across translations; a new translation inherits the existing ranges if none are entered.</p>
          <input type="hidden" name="price_tiers_present" value="1">
          <div id="price-tiers">
            @foreach ($priceTiers as $index => $tier)
              <div class="row price-tier-row">
                <div class="form-group col-md-2"><label>Min travelers</label><input type="number" class="form-control" aria-label="Minimum travelers" data-tier-field="min_travelers" name="price_tiers[{{ $index }}][min_travelers]" min="1" max="99999" value="{{ $tier['min_travelers'] ?? '' }}" required></div>
                <div class="form-group col-md-2"><label>Max travelers</label><input type="number" class="form-control" aria-label="Maximum travelers" data-tier-field="max_travelers" name="price_tiers[{{ $index }}][max_travelers]" min="1" max="99999" value="{{ $tier['max_travelers'] ?? '' }}" placeholder="No limit"></div>
                <div class="form-group col-md-3"><label>Price per person (USD)</label><input type="number" class="form-control" aria-label="Price per person in USD" data-tier-field="price" name="price_tiers[{{ $index }}][price]" min="0.01" max="2147483647" step="0.01" value="{{ $tier['price'] ?? '' }}" required></div>
                <div class="form-group col-md-3"><label>Discount (%)</label><input type="number" class="form-control" aria-label="Discount percentage" data-tier-field="discount" name="price_tiers[{{ $index }}][discount]" min="0" max="90" value="{{ $tier['discount'] ?? 0 }}" required></div>
                <div class="form-group col-md-2"><label>&nbsp;</label><button type="button" class="btn btn-danger btn-sm d-block remove-price-tier">Remove</button></div>
              </div>
            @endforeach
          </div>
          <template id="price-tier-template">
            <div class="row price-tier-row">
              <div class="form-group col-md-2"><label>Min travelers</label><input type="number" class="form-control" aria-label="Minimum travelers" data-tier-field="min_travelers" min="1" max="99999" required></div>
              <div class="form-group col-md-2"><label>Max travelers</label><input type="number" class="form-control" aria-label="Maximum travelers" data-tier-field="max_travelers" min="1" max="99999" placeholder="No limit"></div>
              <div class="form-group col-md-3"><label>Price per person (USD)</label><input type="number" class="form-control" aria-label="Price per person in USD" data-tier-field="price" min="0.01" max="2147483647" step="0.01" required></div>
              <div class="form-group col-md-3"><label>Discount (%)</label><input type="number" class="form-control" aria-label="Discount percentage" data-tier-field="discount" min="0" max="90" value="0" required></div>
              <div class="form-group col-md-2"><label>&nbsp;</label><button type="button" class="btn btn-danger btn-sm d-block remove-price-tier">Remove</button></div>
            </div>
          </template>
          <button type="button" id="add-price-tier" class="btn btn-info btn-sm">Add traveler range</button>
        </div>
        <script>
          document.addEventListener('DOMContentLoaded', function () {
            const list = document.getElementById('price-tiers');
            const reindex = () => list.querySelectorAll('.price-tier-row').forEach((row, index) => {
              row.querySelectorAll('[data-tier-field]').forEach(input => {
                input.name = 'price_tiers[' + index + '][' + input.dataset.tierField + ']';
              });
            });
            document.getElementById('add-price-tier').addEventListener('click', () => {
              list.appendChild(document.getElementById('price-tier-template').content.cloneNode(true));
              reindex();
            });
            list.addEventListener('click', event => {
              const remove = event.target.closest('.remove-price-tier');
              if (remove) {
                remove.closest('.price-tier-row').remove();
                reindex();
              }
            });
          });
        </script>
        <div class="row">
          <div class="form-group col-lg-12">
              <label>Lang</label>
              <select name="lang" class="form-control" style="background-color: #000; color: #fff;" required>

                @if (!empty($productsDetail->lang) && !in_array($productsDetail->lang, ['en', 'id'], true))
                  <option value="{{ $productsDetail->lang }}" @selected(old('lang', $productsDetail->lang) === $productsDetail->lang)>{{ $productsDetail->lang }} (existing)</option>
                @endif
                <option value="en" @selected(old('lang', $productsDetail->lang ?? 'en') === 'en')>English</option>
                <option value="id" @selected(old('lang', $productsDetail->lang ?? 'en') === 'id')>Indonesia</option>
              </select>
          </div>
        </div>
        <div class="row">
          <div class="form-group col-lg-6">
              <label>Slug</label>
              <input type="text" name="slug" id="slug" class="form-control" placeholder="Slug" value="{{ old('slug', $productsDetail->slug ?? '') }}">
          </div>
          <div class="form-group col-lg-6">
                <label>Estimated Tour Duration</label>
                <input type="text" name="tour_duration" class="form-control" placeholder="e.g. 5 hours or 2 days" value="{{ old('tour_duration', $productsDetail->tour_duration ?? '') }}">
          </div>
          </div>
          <div class="form-group">
            <label for="product-visibility">Frontend visibility</label>
            <select id="product-visibility" name="is_visible" class="form-control" style="background-color: #000; color: #fff;">
              <option value="1" @selected((string) old('is_visible', $productsDetail->is_visible ?? 1) === '1')>Visible</option>
              <option value="0" @selected((string) old('is_visible', $productsDetail->is_visible ?? 1) === '0')>Hidden</option>
            </select>
            <small class="text-muted">Hidden products are not shown to visitors.</small>
          </div>
          <div class="row">
            <div class="form-group col-lg-6">
              <label>Recommendation Badge</label>
              <select name="recommendation_badge" class="form-control" style="background-color: #000; color: #fff;">
                <option value="">No badge</option>
                <option value="popular" @selected(old('recommendation_badge', $productsDetail->recommendation_badge ?? '') === 'popular')>Popular</option>
                <option value="best_value" @selected(old('recommendation_badge', $productsDetail->recommendation_badge ?? '') === 'best_value')>Best Value</option>
                <option value="top_pick" @selected(old('recommendation_badge', $productsDetail->recommendation_badge ?? '') === 'top_pick')>Top Pick</option>
              </select>
            </div>
            <div class="form-group col-lg-6">
              <label>Meta Description</label>
              <input class="form-control" id="meta_description" name="meta_description" maxlength="160" value="{{ old('meta_description', $productsDetail->meta_description ?? '') }}">
              <small class="text-muted" id="meta-description-count">0/160</small>
            </div>
          </div>
          <div class="form-group">
            <label for="meta-keyword-entry">Meta Keywords</label>
            @php
              $keywordInput = old('meta_keyword', $productsDetail->meta_keyword ?? '');
              $selectedKeywords = collect(is_array($keywordInput) ? $keywordInput : preg_split('/[,;]+/', (string) $keywordInput))
                ->filter(fn ($keyword) => is_string($keyword) && trim($keyword) !== '')
                ->map(fn ($keyword) => trim($keyword))->unique()->values();
            @endphp
            <div id="meta-keyword-picker" class="form-control d-flex flex-wrap align-items-center" style="height: auto; min-height: 42px; gap: 6px;">
              <div id="meta-keyword-tags" class="d-flex flex-wrap" style="gap: 6px;">
                @foreach ($selectedKeywords as $keyword)
                  <span class="badge badge-info d-inline-flex align-items-center">
                    {{ $keyword }}
                    <button type="button" class="remove-meta-keyword btn btn-link btn-sm p-0 ml-1 text-white" aria-label="Remove {{ $keyword }}">&times;</button>
                    <input type="hidden" name="meta_keyword[]" value="{{ $keyword }}">
                  </span>
                @endforeach
              </div>
              <input type="text" id="meta-keyword-entry" maxlength="40" class="form-control border-0 shadow-none" style="width: 220px; flex: 1;" placeholder="Type a keyword and press Enter">
            </div>
            <small class="form-text text-muted">Add up to 6 keywords by pressing Enter or separating them with commas.</small>
          </div>
        <div class="form-group">
          <label for="meta-title">SEO title <span id="meta-title-count" class="text-muted">0/70</span></label>
          <input id="meta-title" name="meta_title" class="form-control" maxlength="70" value="{{ old('meta_title', $productsDetail->meta_title ?? '') }}" placeholder="Leave empty to use the product name">
        </div>
        <div class="border rounded p-3 mb-3" id="seo-tool">
          <h5 class="mb-2">SEO check</h5>
          <small class="text-muted">Search result preview</small>
          <div id="seo-preview-title" class="text-primary mt-1"></div>
          <div id="seo-preview-url" class="text-success small"></div>
          <div id="seo-preview-description" class="small mb-3"></div>
          <ul id="seo-checklist" class="list-unstyled small mb-0"></ul>
        </div>
        <div class="form-group">
            <label>Des</label>
            <textarea class="form-control" id="product_des" name="product_des" >{{ mediaContentUrls(old('product_des', $productsDetail->product_des ?? '')) }}</textarea>
        </div>
        <div class="form-group">
          <label>Itinerary</label>
          <p>Choose an activity or destination for each stop and optionally add a note. Selected stops are added to the product categories.</p>
          <p id="itinerary-category-message" role="status"></p>
          @php
            $rows = collect(old('itinerary', $itineraryItems))->filter(fn ($row) => is_array($row))
              ->map(fn ($row) => [
                'reference' => is_string($row['reference'] ?? null) ? $row['reference'] : '',
                'note' => is_string($row['note'] ?? null) ? $row['note'] : '',
              ])->values()->all();
            if (empty($rows)) $rows = [['reference' => '', 'note' => '']];
            $knownReferences = $activities->map(fn ($activity) => 'activity:'.$activity->id)
              ->merge($destinasi->map(fn ($destination) => 'destination:'.$destination->id));
          @endphp
          <div id="itinerary-container">
            @foreach($rows as $index => $item)
              @include('admin.includes.product-itinerary-row', ['index' => $index, 'item' => $item])
            @endforeach
          </div>
          <template id="itinerary-template">
            @include('admin.includes.product-itinerary-row', ['index' => '__INDEX__', 'item' => ['reference' => '', 'note' => '']])
          </template>
          <button type="button" class="btn btn-sm btn-success" id="add-itinerary">+ Add Itinerary</button>
          <script>
            document.getElementById('add-itinerary').addEventListener('click', function () {
              var container = document.getElementById('itinerary-container');
              var next = 0;
              container.querySelectorAll('[name^="itinerary["]').forEach(function (el) {
                var m = el.name.match(/^itinerary\[(\d+)\]/);
                if (m) next = Math.max(next, parseInt(m[1], 10) + 1);
              });
              container.insertAdjacentHTML('beforeend', document.getElementById('itinerary-template').innerHTML.replace(/__INDEX__/g, next));
              container.querySelectorAll('.remove-itinerary').forEach(function (b) { b.style.display = ''; });
            });
          </script>
        </div>
        
        @push('js')
        <script>
          
        $(document).ready(function() {
          function syncItineraryCategory(select) {
            var option = select.options[select.selectedIndex];
            var name = option.dataset.type === 'activity' ? 'parent_type[]' : 'destination[]';
            if (!option.dataset.code) return;
            $('input[type="checkbox"]').filter(function() {
              return this.name === name && this.value === option.dataset.code;
            }).prop('checked', true);
          }
          function addMetaKeywords(value) {
            value.split(/[,;\n]+/).forEach(function(keyword) {
              keyword = $.trim(keyword);
              if (!keyword) return;
              var exists = $('#meta-keyword-tags input[name="meta_keyword[]"]').toArray().some(function(input) {
                return input.value.toLowerCase() === keyword.toLowerCase();
              });
              if (exists) return;

              var tag = $('<span>', { class: 'badge badge-info d-inline-flex align-items-center' });
              tag.append(document.createTextNode(keyword + ' '));
              $('<button>', {
                type: 'button',
                class: 'remove-meta-keyword btn btn-link btn-sm p-0 ml-1 text-white',
                text: '×',
                'aria-label': 'Remove ' + keyword
              }).appendTo(tag);
              $('<input>', { type: 'hidden', name: 'meta_keyword[]', value: keyword }).appendTo(tag);
              $('#meta-keyword-tags').append(tag);
            });
          }
          $('#meta-keyword-entry').on('keydown', function(event) {
            if (event.key === 'Enter' || event.key === ',') {
              event.preventDefault();
              addMetaKeywords(this.value);
              this.value = '';
            }
          }).on('blur', function() {
            addMetaKeywords(this.value);
            this.value = '';
          });
          $('#meta-keyword-picker').on('click', '.remove-meta-keyword', function() {
            $(this).closest('.badge').remove();
          });
          $('form').on('submit', function() {
            addMetaKeywords($('#meta-keyword-entry').val());
          });
          $(document).on('change', '.itinerary-reference', function() { syncItineraryCategory(this); });
          $('.itinerary-reference').each(function() { syncItineraryCategory(this); });
          $(document).on('change', 'input[name="parent_type[]"], input[name="destination[]"]', function() {
            if (this.checked) return;
            var checkbox = this;
            var referenced = $('.itinerary-reference').toArray().some(function(select) {
              var option = select.options[select.selectedIndex];
              var name = option.dataset.type === 'activity' ? 'parent_type[]' : 'destination[]';
              return name === checkbox.name && option.dataset.code === checkbox.value;
            });
            if (referenced) {
              this.checked = true;
              $('#itinerary-category-message').text('Remove the itinerary stop before unchecking its category.');
            }
          });
          
          $(document).on('click', '.remove-itinerary', function(e) {
            e.preventDefault();
            $(this).closest('.itinerary-item').remove();
            updateRemoveButtons();
          });
          
          function updateRemoveButtons() {
            if ($('.itinerary-item').length > 1) {
              $('.remove-itinerary').show();
            } else {
              $('.remove-itinerary').hide();
            }
          }
          updateRemoveButtons();
        });
        </script>
        @endpush
        <div class="row">
          <div class="form-group col-lg-6">
              <label>Included</label>
              <textarea class="form-control" id="product_included" name="product_included" >{{ mediaContentUrls(old('product_included', $productsDetail->product_included ?? '')) }}</textarea>
          </div>
          <div class="form-group col-lg-6">
              <label>Excluded</label>
              <textarea class="form-control" id="product_excluded" name="product_excluded" >{{ mediaContentUrls(old('product_excluded', $productsDetail->product_excluded ?? '')) }}</textarea>
          </div>
        </div>
        <div class="form-group">
            <label>Aktivity</label>
            <div class="row">
            @php $activitySelection = old('categories_present') ? old('parent_type', []) : explode(';', $productsDetail->parent_type ?? ''); @endphp
            @foreach($activities as $activity)
              <div class="col-md-6">
                <label class="checkbox-inline">
                  <input type="checkbox" name="parent_type[]" value="{{ $activity->code }}" @checked(in_array($activity->code, $activitySelection)) />
                  {{ $activity->name }} - {{ $activity->lang }}
                </label>
              </div>
            @endforeach
            </div>
        </div>
        <div class="form-group">
            <label>Destination  </label>
              <div class="row">

                @php $destinationSelection = old('categories_present') ? old('destination', []) : explode(';', $productsDetail->dst_type ?? ''); @endphp
                @foreach($destinasi as $desti)
                  <div class="col-md-6">
                    <label class="checkbox-inline">
                      <input type="checkbox" name="destination[]" value="{{ $desti->code }}" @checked(in_array($desti->code, $destinationSelection)) />
                      {{ $desti->name }} - {{ $desti->lang }}
                    </label>
                  </div>
                @endforeach
            </div>
        </div>
        <div class="form-group">
            <label for="document-dropzone">Product photos</label>
            <p class="text-muted">Drag photos to reorder them, or use the arrow buttons. The first photo is the cover.</p>
            <div class="needsclick dropzone" id="document-dropzone"></div>
            <small id="product-photo-order-status" class="text-muted" role="status" aria-live="polite"></small>
            <small id="product-upload-status" class="text-warning d-block" role="status" aria-live="polite"></small>
        </div>
        <button type="submit" id="product-save" class="btn btn-fill btn-primary">Simpan</button>
      </form>

      </div>
    </div>
  </div>
  
</div>
          <!-- <textarea class="my-edit form-control" id="my-edit" name="wysiwyg-editor"></textarea> -->
          
  @push('js')
  <script src="//cdn.ckeditor.com/4.6.2/standard/ckeditor.js"></script>
  <script src="{{ asset('black/js/product-photo-order.js') }}?v={{ filemtime(public_path('black/js/product-photo-order.js')) }}"></script>
  <script>
    var options = {
      filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
      filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token=',
      filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
      filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token='
    };
    CKEDITOR.replace('product_des', options);
    CKEDITOR.replace('product_included', options);
    CKEDITOR.replace('product_excluded', options);

    function updateSeoTool() {
        var name = $('#product_name').val() || '';
        var title = $('#meta-title').val() || (name ? name + ' | Bali Tour Packages - Bali Scenic' : '');
        var desc = $('#meta_description').val();
        var content = (CKEDITOR.instances.product_des ? CKEDITOR.instances.product_des.getData() : '');
        var plain = $('<div>').html(content).text().replace(/\s+/g, ' ').trim();
        var finalDesc = desc || plain.substring(0, 157);
        var slug = $('#slug').val() || generateSlug(name);
        var lang = $('select[name="lang"]').val() || 'en';
        $('#meta-title-count').text(($('#meta-title').val() || '').length + '/70');
        $('#meta-description-count').text((desc || '').length + '/160');
        $('#seo-preview-title').text(title);
        $('#seo-preview-url').text(window.location.origin + '/' + lang + '/mix-detail/' + slug);
        $('#seo-preview-description').text(finalDesc);
        var kw = $('input[name="meta_keyword[]"]').map(function () { return this.value; }).get();
        var hay = (title + ' ' + finalDesc).toLowerCase();
        var checks = [
            [title.length >= 30 && title.length <= 70, 'SEO title 30-70 characters (' + title.length + ')'],
            [finalDesc.length >= 70 && finalDesc.length <= 160, 'Meta description 70-160 characters (' + finalDesc.length + ')'],
            [kw.length > 0, 'At least one keyword'],
            [kw.length > 0 && kw.some(function (k) { return k && hay.indexOf(k.toLowerCase()) !== -1; }), 'Keyword appears in title or description']
        ];
        $('#seo-checklist').html(checks.map(function (c) {
            return '<li class="' + (c[0] ? 'text-success' : 'text-danger') + '">' + (c[0] ? '✔ ' : '✖ ') + $('<span>').text(c[1]).html() + '</li>';
        }).join(''));
    }
    $(document).on('input change keyup', '#product_name, #slug, #meta-title, #meta_description, select[name="lang"], #meta-keyword-tags', updateSeoTool);
    CKEDITOR.instances.product_des.on('change', updateSeoTool);
    CKEDITOR.instances.product_des.on('instanceReady', updateSeoTool);
    setInterval(updateSeoTool, 2000);

    // Function to generate slug from name
    function generateSlug(text) {
        return text
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9\s-]/g, '') // Remove invalid chars
            .replace(/[\s_-]+/g, '-')    // Collapse whitespace and replace by -
            .replace(/^-+|-+$/g, '');    // Remove dashes from start and end
    }

    // Listen for changes on the name input to auto-generate slug
    $('#product_name').on('keyup', function() {
        @if(!isset($productsDetail))
        const name = $(this).val();
        const slug = generateSlug(name);
        $('#slug').val(slug);
        @endif
    });


    Dropzone.options.documentDropzone = {
      url: '{{ route('products.storeMedia') }}',
      maxFilesize: 10,
      acceptedFiles: '.png, .jpg, .jpeg, .webp',
      addRemoveLinks: true,
      headers: {
        'X-CSRF-TOKEN': "{{ csrf_token() }}"
      },
      success: function (file, response) {
        if (!response || typeof response.name !== 'string' || !response.name) {
          file.status = Dropzone.ERROR;
          this.emit('error', file, 'The uploaded photo could not be saved. Remove it and try again.');
          return;
        }
        file.productPhotoName = response.name;
        this.productPhotoOrder.setName(file, response.name);
      },
      removedfile: function (file) {
        var name = file.productPhotoName;
        if (name && !file.existingPhoto) $.ajax({
            headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
            type:'POST',
            url: '{{ route('products.deleteMedia') }}',
            data : {"filetodelete" : name},
            error: function () { alert('Could not delete the product photo. Please try again.'); }
        });
        if (file.previewElement) file.previewElement.remove();
        this.productPhotoOrder.update();
      },
      init: function () {
        var dropzone = this;
        var form = $('#product-form');
        var saveButton = $('#product-save');
        var uploadStatus = $('#product-upload-status');
        var storedPhotos = @json($storedProductPhotos);
        var photos = @json($productPhotos);
        if (!Array.isArray(photos)) photos = [];

        this.productPhotoOrder = window.setupProductPhotoOrder(this.element, document.getElementById('product-photo-order-status'));
        this.on('addedfile', function (file) {
          dropzone.productPhotoOrder.attach(file);
          updateUploadState();
        });
        this.on('complete', updateUploadState);
        this.on('removedfile', updateUploadState);
        form.on('submit', function (event) {
          if (!updateUploadState()) event.preventDefault();
        });

        photos.forEach(function (name) {
          var mockFile = {
            name: name, size: 12345, type: 'image/jpeg', accepted: true,
            status: Dropzone.SUCCESS, productPhotoName: name, existingPhoto: storedPhotos.indexOf(name) !== -1
          };
          dropzone.emit('addedfile', mockFile);
          dropzone.emit('thumbnail', mockFile, @json(mediaPhotoUrl('products', '')) + encodeURIComponent(name));
          dropzone.emit('complete', mockFile);
          dropzone.files.push(mockFile);
          dropzone.productPhotoOrder.setName(mockFile, name);
        });

        function updateUploadState() {
          var hasFailed = dropzone.files.some(function (file) {
            return file.status === Dropzone.ERROR || file.status === Dropzone.CANCELED;
          });
          var isUploading = dropzone.files.some(function (file) {
            return file.status !== Dropzone.SUCCESS && file.status !== Dropzone.ERROR && file.status !== Dropzone.CANCELED;
          });
          saveButton.prop('disabled', isUploading || hasFailed);
          uploadStatus.text(isUploading
            ? 'Please wait until all photos finish uploading.'
            : (hasFailed ? 'Remove failed photos and upload them again before saving.' : ''));
          return !isUploading && !hasFailed;
          }
        updateUploadState();
      }
    };
    
  </script>
 
  @endpush
@endsection
