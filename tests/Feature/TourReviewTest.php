<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class TourReviewTest extends TestCase
{
    private array $server;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('tour_packages', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('slug');
            $table->string('tour_name');
            $table->string('lang');
            $table->text('itinerary')->nullable();
            $table->text('price')->nullable();
            $table->text('pickup')->nullable();
            $table->text('payment')->nullable();
            $table->text('note')->nullable();
            $table->text('destination')->nullable();
            $table->text('activity')->nullable();
            $table->string('area_tour')->nullable();
        });
        Schema::create('tour_fotos', function (Blueprint $table) {
            $table->string('code');
            $table->text('foto');
        });
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_visible')->default(true);
            $table->string('code');
            $table->string('slug');
            $table->string('product_name');
            $table->string('lang');
            $table->text('product_foto')->nullable();
            $table->text('product_des')->nullable();
            $table->text('parent_type')->nullable();
            $table->text('dst_type')->nullable();
            $table->text('meta_keyword')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_title', 70)->nullable();
            $table->string('tour_duration', 100)->nullable();
            $table->string('recommendation_badge', 30)->nullable();
            $table->decimal('price', 10, 2);
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->unsignedTinyInteger('discount_percent_2_3')->default(0);
            $table->unsignedTinyInteger('discount_percent_4_plus')->default(0);
            $table->json('price_tiers')->nullable();
            $table->text('itinerary')->nullable();
            $table->text('product_included')->nullable();
            $table->text('product_excluded')->nullable();
            $table->timestamps();
        });
        Schema::create('wishlist_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('item_type', 30);
            $table->string('item_code', 100);
            $table->timestamps();
            $table->unique(['user_id', 'item_type', 'item_code']);
        });
        Schema::create('destinations', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('lang');
            $table->string('name')->nullable();
            $table->string('slug')->nullable();
            $table->string('type')->nullable();
            $table->text('deskripsi')->nullable();
            $table->boolean('show_on_home')->default(false);
            $table->boolean('is_home_featured')->default(false);
        });
        Schema::create('destination_fotos', function (Blueprint $table) {
            $table->string('code');
            $table->text('foto');
        });
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('lang');
            $table->string('name')->nullable();
            $table->string('slug')->nullable();
        });
        Schema::create('activity_fotos', function (Blueprint $table) {
            $table->string('code');
            $table->text('foto');
        });
        Schema::create('travel_guides', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('title');
            $table->string('slug');
            $table->string('lang');
            $table->text('content');
            $table->unsignedBigInteger('read_count')->default(0);
            $table->json('tags')->nullable();
            $table->string('meta_description')->nullable();
            $table->text('photos')->nullable();
            $table->timestamps();
        });
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('no_reservasi');
            $table->string('guest_email');
            $table->string('guest_name');
            $table->string('code_service');
            $table->string('tgl_reservasi')->nullable();
            $table->string('cek_in')->nullable();
            $table->string('cek_out')->nullable();
            $table->string('adult')->nullable();
            $table->decimal('total', 13, 2)->nullable();
            $table->decimal('guest_paid', 10, 2)->nullable();
            $table->string('payment_type')->nullable();
            $table->string('status')->nullable();
            $table->string('book_status')->nullable();
        });
        Schema::create('review_ratings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_id');
            $table->string('product_code');
            $table->string('guest_name');
            $table->string('guest_email');
            $table->text('comments');
            $table->integer('star_rating');
            $table->string('status');
            $table->timestamps();
        });
        Schema::create('short_review_links', function (Blueprint $table) {
            $table->id();
            $table->string('token_hash', 64)->unique();
            $table->text('target_url');
            $table->dateTime('expires_at');
        });
        foreach (['facilities', 'transports', 'packages', 'artikels', 'galleries'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->string('lang')->nullable();
            });
        }

        DB::table('tour_packages')->insert([
            'code' => 'TOUR1', 'slug' => 'bali-tour', 'tour_name' => 'Bali Tour',
            'lang' => 'en', 'destination' => '', 'activity' => '', 'area_tour' => '1',
        ]);
        DB::table('tour_fotos')->insert(['code' => 'TOUR1', 'foto' => 'tour.webp;']);
        DB::table('reservations')->insert([
            'no_reservasi' => 'BOOK1', 'guest_email' => 'guest@example.test',
            'guest_name' => 'Guest', 'code_service' => 'TOUR1',
        ]);

        $this->server = $_SERVER;
        $_SERVER['HTTP_HOST'] = 'localhost';
        $_SERVER['REQUEST_URI'] = '/tour_packages/bali-tour';
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        parent::tearDown();
    }

    private function reviewLink(array $overrides = []): string
    {
        return URL::temporarySignedRoute('tour_reviews.form', now()->addDay(), array_merge([
            'slug' => 'bali-tour', 'email' => 'guest@example.test', 'booking' => 'BOOK1',
        ], $overrides));
    }

    public function test_public_pages_receive_their_banner_and_title_defaults(): void
    {
        $this->get(route('activities', ['locale' => 'en']))->assertOk()
            ->assertSee('/assets/img/banner/5.webp', false)
            ->assertSee('<title>Bali Activities - Bali Scenic</title>', false);

        $this->view('pages.activity', [
            'activity' => collect(),
            'banner' => 'custom.webp',
            'judul' => 'Custom Activities',
        ])->assertSee('/assets/img/banner/custom.webp', false)
            ->assertSee('<title>Custom Activities - Bali Scenic</title>', false);

        Schema::create('travel_area', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        $this->get(route('destinations', ['locale' => 'en']))->assertOk()
            ->assertSee('/assets/img/banner/1.webp', false);

        DB::table('tour_packages')->delete();
        $this->get(route('tour_packages', ['locale' => 'en']))->assertOk()
            ->assertSee('/assets/img/banner/1.webp', false);

        $this->get(route('transfer', ['locale' => 'en']))->assertOk()
            ->assertSee('/assets/img/banner/5.webp', false);
    }

    public function test_localized_urls_redirect_legacy_paths_and_keep_the_selected_language(): void
    {
        $this->withHeaders(['Accept-Language' => 'id-ID,id;q=0.9'])
            ->get('/?destination=Ubud')->assertRedirect(route('home', ['locale' => 'en']).'?destination=Ubud');
        $this->get('/id/tour_packages?destination=Ubud')->assertOk()
            ->assertSee(route('tour_packages', ['locale' => 'en']).'?destination=Ubud', false)
            ->assertSee(route('tour_packages', ['locale' => 'id']).'?destination=Ubud', false);
        $this->get('/tour_packages?destination=Ubud')
            ->assertRedirect(route('tour_packages', ['locale' => 'id']).'?destination=Ubud');
        $this->get('/en/tour_packages?destination=Ubud')->assertOk();
        $this->get('/tour_packages?destination=Ubud')
            ->assertRedirect(route('tour_packages', ['locale' => 'en']).'?destination=Ubud');
        $this->get('/fr/tour_packages')->assertNotFound();
        $this->get('/customer/bookings')->assertRedirect(route('customer.login'));
    }

    public function test_default_language_is_english_even_if_application_locale_has_changed(): void
    {
        config(['app.locale' => 'id']);

        $this->withHeaders(['Accept-Language' => 'id-ID,id;q=0.9'])
            ->get('/')
            ->assertRedirect(route('home', ['locale' => 'en']));
    }

    public function test_detail_language_switch_uses_translated_slug_or_returns_to_original(): void
    {
        DB::table('tour_packages')->insert([
            'code' => 'TOUR1', 'slug' => 'wisata-bali', 'tour_name' => 'Wisata Bali',
            'lang' => 'id', 'destination' => '', 'activity' => '', 'area_tour' => '1',
        ]);
        $this->get('/en/tour_packages/bali-tour?source=search')->assertOk()
            ->assertSee(route('tour_packages.detail', ['locale' => 'id', 'slug' => 'bali-tour']).'?source=search', false);
        $this->get('/id/tour_packages/bali-tour?source=search')
            ->assertRedirect(route('tour_packages.detail', ['locale' => 'id', 'slug' => 'wisata-bali']).'?source=search');
        $this->get('/id/tour_packages/wisata-bali')->assertOk()->assertSee('Wisata Bali');
        $this->get('/en/tour_packages/wisata-bali')
            ->assertRedirect(route('tour_packages.detail', ['locale' => 'en', 'slug' => 'bali-tour']));
        DB::table('tour_packages')->where('lang', 'id')->delete();
        $this->get('/id/tour_packages/bali-tour')
            ->assertRedirect(route('tour_packages.detail', ['locale' => 'en', 'slug' => 'bali-tour']))
            ->assertSessionHas('locale_message');
        $this->get('/en/tour_packages/bali-tour')->assertOk()
            ->assertSee('This page is not available in the selected language.');
        $this->get('/en/tour_packages/missing')->assertNotFound();
    }

    public function test_listing_uses_url_language_and_matching_slugs_can_exist_in_both_languages(): void
    {
        DB::table('tour_packages')->insert([
            'code' => 'TOUR1', 'slug' => 'bali-tour', 'tour_name' => 'Tur Bali Indonesia',
            'lang' => 'id', 'destination' => '', 'activity' => '', 'area_tour' => '1',
        ]);
        $this->get('/en/tour_packages')->assertOk()->assertSee('Bali Tour')->assertDontSee('Tur Bali Indonesia');
        $this->get('/id/tour_packages')->assertOk()->assertSee('Tur Bali Indonesia')
            ->assertViewHas('tour', fn ($tours) => $tours->count() === 1 && $tours->first()->lang === 'id');
        $this->get('/id/tour_packages/bali-tour')->assertOk()->assertSee('Tur Bali Indonesia');
        $this->get('/en/tour_packages/bali-tour')->assertOk()->assertSee('Bali Tour');
    }

    public function test_language_redirects_support_products_activities_and_destinations(): void
    {
        DB::table('products')->insert([
            ['code' => 'P1', 'slug' => 'adventure', 'product_name' => 'Adventure', 'lang' => 'en', 'price' => 25],
            ['code' => 'P1', 'slug' => 'petualangan', 'product_name' => 'Petualangan', 'lang' => 'id', 'price' => 25],
        ]);
        foreach (['activities' => 'activity_fotos', 'destinations' => 'destination_fotos'] as $table => $photos) {
            DB::table($table)->insert([
                ['code' => 'A1', 'slug' => 'english-place', 'name' => 'Place', 'lang' => 'en'],
                ['code' => 'A1', 'slug' => 'tempat-indonesia', 'name' => 'Tempat', 'lang' => 'id'],
            ]);
            DB::table($photos)->insert(['code' => 'A1', 'foto' => 'place.webp']);
        }
        $this->get('/id/mix-detail/adventure')->assertRedirect('/id/mix-detail/petualangan');
        $this->get('/id/activities/english-place')->assertRedirect('/id/activities/tempat-indonesia');
        $this->get('/id/destinations/english-place')->assertRedirect('/id/destinations/tempat-indonesia');
    }

    public function test_product_share_links_and_metadata_use_the_localized_public_url_and_first_photo(): void
    {
        DB::table('products')->insert([
            'code' => 'P1', 'slug' => 'petualangan', 'product_name' => 'Bali & Adventure',
            'lang' => 'id', 'price' => 25, 'product_foto' => ' ; first.jpg ; second.jpg ',
            'product_des' => 'Petualangan di Bali',
        ]);
        $url = route('mix_packages.detail', ['locale' => 'id', 'slug' => 'petualangan']);
        $image = route('product.share-image', ['id' => 1, 'version' => substr(hash('sha256', 'first.jpg'), 0, 16)]);

        $response = $this->get('/id/mix-detail/petualangan?source=search')->assertOk();
        $response->assertSee('<meta property="og:url" content="'.$url.'">', false)
            ->assertSee('<meta property="og:image" content="'.$image.'">', false)
            ->assertSee('<meta property="og:image:type" content="image/jpeg">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta property="og:image:height" content="630">', false)
            ->assertSee('<meta name="twitter:image" content="'.$image.'">', false)
            ->assertSee('https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($url), false)
            ->assertSee('https://api.whatsapp.com/send?text='.rawurlencode('Bali & Adventure '.$url), false)
            ->assertSee('https://twitter.com/intent/tweet?url='.rawurlencode($url).'&amp;text='.rawurlencode('Bali & Adventure'), false)
            ->assertSee('bi-instagram', false)
            ->assertSee('bi-tiktok', false)
            ->assertDontSee('<meta property="og:image" content="'.mediaPhotoUrl('products', 'second.jpg').'">', false);
    }

    public function test_product_share_image_falls_back_when_photos_are_empty(): void
    {
        DB::table('products')->insert([
            'code' => 'P1', 'slug' => 'adventure', 'product_name' => 'Adventure',
            'lang' => 'en', 'price' => 25, 'product_foto' => ' ; ',
        ]);

        $fallback = getimagesize(public_path('assets/img/social-fallback.jpg'));
        $this->assertSame([512, 512, IMAGETYPE_JPEG], array_slice($fallback, 0, 3));
        $this->assertLessThanOrEqual(256 * 1024, filesize(public_path('assets/img/social-fallback.jpg')));
        $this->get('/en/mix-detail/adventure')->assertOk()
            ->assertSee('<meta property="og:image" content="'.asset('assets/img/social-fallback.jpg').'">', false)
            ->assertSee('<meta property="og:image:width" content="512">', false)
            ->assertSee('<meta property="og:image:height" content="512">', false);
    }

    public function test_sitemap_contains_only_available_localized_public_urls(): void
    {
        config(['app.url' => 'https://example.test']);
        DB::table('tour_packages')->insert([
            ['code' => 'TOUR1', 'slug' => 'wisata-bali', 'tour_name' => 'Wisata Bali', 'lang' => 'id'],
            ['code' => 'NO_PHOTO', 'slug' => 'no-photo', 'tour_name' => 'No photo', 'lang' => 'en'],
        ]);
        DB::table('products')->insert([
            'code' => 'PRODUCT1', 'slug' => 'paket-bali', 'product_name' => 'Paket Bali',
            'lang' => 'id', 'price' => 25,
        ]);
        DB::table('activities')->insert(['code' => 'A1', 'slug' => 'rafting', 'name' => 'Rafting', 'lang' => 'en']);
        DB::table('activity_fotos')->insert(['code' => 'A1', 'foto' => 'rafting.webp']);
        DB::table('destinations')->insert(['code' => 'D1', 'slug' => 'ubud', 'name' => 'Ubud', 'lang' => 'id']);
        DB::table('destination_fotos')->insert(['code' => 'D1', 'foto' => 'ubud.webp']);
        $response = $this->get('/sitemap')->assertOk()->assertHeader('content-type', 'text/xml; charset=utf-8');
        $xml = $response->getContent();
        $document = simplexml_load_string($xml);
        $this->assertNotFalse($document);
        $urls = array_map('strval', iterator_to_array($document->xpath('//*[local-name()="loc"]')));
        $this->assertContains('https://example.test/en', $urls);
        $this->assertContains('https://example.test/id/tour_packages/wisata-bali', $urls);
        $this->assertContains('https://example.test/en/tour_packages/bali-tour', $urls);
        $this->assertContains('https://example.test/id/mix-detail/paket-bali', $urls);
        $this->assertContains('https://example.test/en/activities/rafting', $urls);
        $this->assertContains('https://example.test/id/destinations/ubud', $urls);
        $this->assertNotContains('https://example.test/en/tour_packages/no-photo', $urls);
        $this->assertNotContains('https://example.test/customer/bookings', $urls);
        $this->assertNotContains('https://example.test/checkout/product/1', $urls);
    }

    public function test_public_page_shows_only_active_tour_reviews_and_not_the_form(): void
    {
        foreach ([
            ['TOUR1', 'active', 'Visible review'],
            ['TOUR1', 'inactive', 'Hidden review'],
            ['OTHER', 'active', 'Other tour review'],
        ] as [$code, $status, $comment]) {
            DB::table('review_ratings')->insert([
                'booking_id' => 'BOOK1', 'product_code' => $code, 'guest_name' => 'Guest',
                'guest_email' => 'guest@example.test', 'comments' => $comment,
                'star_rating' => 5, 'status' => $status, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->get(route('tour_packages.detail', 'bali-tour'))
            ->assertOk()->assertSee('Visible review')
            ->assertDontSee('Hidden review')->assertDontSee('Other tour review')
            ->assertDontSee('Write a Review');
    }

    public function test_rating_summaries_use_all_valid_active_reviews_on_home_listing_and_details(): void
    {
        DB::table('products')->insert([
            'code' => 'PRODUCT1', 'slug' => 'bali-product', 'product_name' => 'Bali Product',
            'lang' => 'en', 'price' => 25, 'product_des' => 'Description',
            'product_foto' => 'product.webp;', 'parent_type' => '',
        ]);
        foreach ([
            ['TOUR1', 'active', 5], ['TOUR1', 'active', 5], ['TOUR1', 'active', 5],
            ['TOUR1', 'active', 5], ['TOUR1', 'active', 4], ['TOUR1', 'active', 4],
            ['TOUR1', 'active', 4], ['TOUR1', 'deactive', 1], ['TOUR1', 'active', 6],
            ['PRODUCT1', 'active', 5], ['PRODUCT1', 'active', 4],
        ] as [$code, $status, $rating]) {
            DB::table('review_ratings')->insert([
                'booking_id' => 'BOOK1', 'product_code' => $code, 'guest_name' => 'Guest',
                'guest_email' => 'guest@example.test', 'comments' => 'Review',
                'star_rating' => $rating, 'status' => $status, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('travel_guides')->insert([
            'code' => 'GUIDE1', 'title' => 'Bali Travel Guide', 'slug' => 'bali-travel-guide',
            'lang' => 'en', 'content' => '<p>Explore Bali with local tips.</p>',
            'meta_description' => 'Local tips for exploring Bali.',
            'photos' => 'guide.webp;', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get(route('home'))->assertOk()->assertSee('4.6 (7)')->assertSee('4.5 (2)')
            ->assertDontSee('4.8 (95)')
            ->assertSee('Bali Travel Guide')
            ->assertSee(route('travel_guides.detail', ['slug' => 'bali-travel-guide']))
            ->assertSee(asset('assets/img/travel-guide/guide.webp'));
        $this->get(route('tour_packages'))->assertOk()->assertSee('4.6 (7)')->assertSee('4.5 (2)')
            ->assertDontSee('4.8 (95)');
        $this->get(route('tour_packages.detail', 'bali-tour'))->assertOk()->assertSee('4.6 (7)')
            ->assertDontSee('4.5 (2)');
        $this->get(route('mix_packages.detail', 'bali-product'))->assertOk()->assertSee('4.5 (2)')
            ->assertDontSee('4.8 (95)')->assertSee('bi-star-half', false);
    }

    public function test_unreviewed_services_show_no_rating(): void
    {
        $this->get(route('tour_packages.detail', 'bali-tour'))->assertOk()
            ->assertSee('No reviews yet')->assertDontSee('Rated 0');
    }

    public function test_home_displays_selected_main_and_additional_destinations_only(): void
    {
        DB::table('destinations')->insert([
            [
                'code' => 'DST1', 'name' => 'Main Beach', 'slug' => 'main-beach', 'lang' => 'en',
                'type' => 'south', 'deskripsi' => 'Featured beach.',
                'show_on_home' => true, 'is_home_featured' => true,
            ],
            [
                'code' => 'DST2', 'name' => 'Ubud Escape', 'slug' => 'ubud-escape', 'lang' => 'en',
                'type' => 'ubud', 'deskripsi' => 'Additional destination.',
                'show_on_home' => true, 'is_home_featured' => false,
            ],
            [
                'code' => 'DST3', 'name' => 'Hidden Place', 'slug' => 'hidden-place', 'lang' => 'en',
                'type' => 'north', 'deskripsi' => 'Not selected for home.',
                'show_on_home' => false, 'is_home_featured' => false,
            ],
        ]);
        DB::table('destination_fotos')->insert([
            ['code' => 'DST1', 'foto' => 'main.webp;'],
            ['code' => 'DST2', 'foto' => 'ubud.webp;'],
            ['code' => 'DST3', 'foto' => 'hidden.webp;'],
        ]);

        $this->get(route('home', ['locale' => 'en']))
            ->assertOk()->assertSee('Main Beach')->assertSee('Ubud Escape')
            ->assertDontSee('Hidden Place')
            ->assertSee(route('destinations.detail', ['slug' => 'main-beach']))
            ->assertSee(route('destinations.detail', ['slug' => 'ubud-escape']));
    }

    public function test_signed_link_is_required_and_must_match_the_reservation(): void
    {
        DB::table('reservations')->insert([
            'no_reservasi' => 'BOOK2', 'guest_email' => 'guest@example.test',
            'guest_name' => 'Guest', 'code_service' => 'OTHER',
        ]);
        $expired = URL::temporarySignedRoute('tour_reviews.form', now()->subMinute(), [
            'slug' => 'bali-tour', 'email' => 'guest@example.test', 'booking' => 'BOOK1',
        ]);
        $this->get(route('tour_reviews.form', 'bali-tour'))->assertForbidden();
        $this->get($expired)->assertForbidden();
        $this->get($this->reviewLink(['email' => 'other@example.test']))->assertForbidden();
        $this->get($this->reviewLink(['booking' => 'OTHER']))->assertForbidden();
        $this->get($this->reviewLink(['booking' => 'BOOK2']))->assertForbidden();
        $this->get($this->reviewLink() . '&booking=OTHER')->assertForbidden();
        $this->get($this->reviewLink())
            ->assertOk()->assertSee('Write a Review')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertDontSee('googletagmanager', false);
    }

    public function test_review_submission_uses_verified_reservation_and_validates_input(): void
    {
        $link = $this->reviewLink();
        $this->post($link, ['rating' => 6, 'comment' => 'Invalid'])
            ->assertSessionHasErrors('rating');
        $this->assertDatabaseCount('review_ratings', 0);

        $this->post($link, [
            'rating' => 5, 'comment' => 'Great tour', 'email' => 'other@example.test',
            'booking' => 'OTHER', 'product_code' => 'OTHER', 'name' => 'Someone else',
        ])->assertRedirect($link);

        $this->assertDatabaseHas('review_ratings', [
            'booking_id' => 'BOOK1', 'product_code' => 'TOUR1', 'guest_name' => 'Guest',
            'guest_email' => 'guest@example.test', 'comments' => 'Great tour', 'star_rating' => 5,
        ]);
        $this->post(route('review.store'), ['product_code' => 'TOUR1'])->assertForbidden();
    }

    public function test_only_admin_can_create_link_for_matching_booking(): void
    {
        $this->get(route('tour_reviews.link', 'bali-tour'))->assertRedirect(route('login'));
        $user = new User();
        $user->role = 'user';
        $this->actingAs($user)->get(route('tour_reviews.link', 'bali-tour'))->assertForbidden();
        $this->post(route('tour_reviews.link.create', 'bali-tour'), [
            'email' => 'guest@example.test', 'booking' => 'BOOK1',
        ])->assertForbidden();

        $user->role = 'admin';
        $this->actingAs($user)->get(route('tour_reviews.link', 'bali-tour'))->assertOk();
        $this->post(route('tour_reviews.link.create', 'bali-tour'), [
            'email' => 'guest@example.test', 'booking' => 'WRONG',
        ])->assertSessionHasErrors('booking');
        $this->post(route('tour_reviews.link.create', 'bali-tour'), [
            'email' => 'guest@example.test', 'booking' => 'BOOK1',
        ])->assertOk()->assertSee('signature=', false);
    }

    public function test_admin_can_create_a_signed_product_review_link_from_order(): void
    {
        DB::table('products')->insert([
        'code' => 'PRODUCT1', 'slug' => 'bali-product', 'product_name' => 'Bali Product',
        'lang' => 'en', 'price' => 25, 'product_des' => 'Product description',
        ]);
        DB::table('reservations')->insert([
        'no_reservasi' => 'BOOK2', 'guest_email' => 'product@example.test',
        'guest_name' => 'Product Guest', 'code_service' => 'PRODUCT1',
        ]);
        $admin = new User();
        $admin->id = 1;
        $admin->role = 'admin';
        $this->actingAs($admin)->get(route('pages.orders.detail', 2))
        ->assertOk()->assertSee('Create review link');
        $response = $this->post(route('pages.orders.review-link', 2))->assertOk();
        preg_match('/<textarea id="review-link"[^>]*>(.*?)<\\/textarea>/s', $response->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);
        $shortLink = html_entity_decode($matches[1], ENT_QUOTES);
        auth()->logout();
        $link = $this->get($shortLink)->assertRedirect()->headers->get('Location');
        $this->assertTrue(URL::hasValidSignature(\Illuminate\Http\Request::create($link)));
        $this->get(route('mix_packages.detail', 'bali-product'))->assertOk()->assertDontSee('Write a Review');
        $this->get(route('product_reviews.form', 'bali-product'))->assertForbidden();
        $this->get($link.'&booking=OTHER')->assertForbidden();
        $wrongBookingLink = URL::temporarySignedRoute('product_reviews.form', now()->addDay(), [
            'slug' => 'bali-product', 'email' => 'guest@example.test', 'booking' => 'BOOK1',
        ]);
        $this->get($wrongBookingLink)->assertForbidden();
        $expiredLink = URL::temporarySignedRoute('product_reviews.form', now()->subMinute(), [
            'slug' => 'bali-product', 'email' => 'product@example.test', 'booking' => 'BOOK2',
        ]);
        $this->get($expiredLink)->assertForbidden();
        $this->get($link)->assertOk()->assertSee('Write a Review')
        ->assertHeader('Referrer-Policy', 'no-referrer')->assertDontSee('googletagmanager', false);
        $this->post($link, ['rating' => 6, 'comment' => 'Invalid'])->assertSessionHasErrors('rating');
        $this->post($link, ['rating' => 5, 'comment' => 'Great product', 'name' => 'Forged'])
        ->assertRedirect($link);
        $this->assertDatabaseHas('review_ratings', [
        'booking_id' => 'BOOK2', 'product_code' => 'PRODUCT1', 'guest_name' => 'Product Guest',
        'comments' => 'Great product', 'star_rating' => 5, 'status' => 'active',
        ]);
        $this->get(route('mix_packages.detail', 'bali-product'))->assertOk()->assertSee('Great product');
        $this->post(route('review.store'), ['product_code' => 'PRODUCT1'])->assertForbidden();
        DB::table('reservations')->where('no_reservasi', 'BOOK2')->delete();
        $this->get($link)->assertForbidden();
        $this->get($this->get($shortLink)->assertRedirect()->headers->get('Location'))->assertForbidden();
    }

    public function test_participant_review_link_supports_multiple_named_product_reviews(): void
    {
        DB::table('products')->insert([
            'code' => 'PRODUCT1', 'slug' => 'bali-product', 'product_name' => 'Bali Product',
            'lang' => 'en', 'price' => 25,
        ]);
        DB::table('reservations')->insert([
            'no_reservasi' => 'BOOK2', 'guest_email' => 'product@example.test',
            'guest_name' => 'Booking Guest', 'code_service' => 'PRODUCT1',
        ]);
        $this->post(route('pages.orders.participant-review-link', 2))->assertRedirect(route('login'));
        $user = new User();
        $user->id = 1;
        $user->role = 'user';
        $this->actingAs($user)->post(route('pages.orders.participant-review-link', 2))->assertForbidden();
        $user->role = 'admin';
        $this->actingAs($user)->get(route('pages.orders.detail', 2))
            ->assertOk()->assertSee('Create review link')->assertSee('Create participant review link');
        $response = $this->post(route('pages.orders.participant-review-link', 2))->assertOk();
        preg_match('/<textarea id="participant-review-link"[^>]*>(.*?)<\\/textarea>/s', $response->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);
        $shortLink = html_entity_decode($matches[1], ENT_QUOTES);
        auth()->logout();
        $link = $this->get($shortLink)->assertRedirect()->headers->get('Location');
        $this->assertStringNotContainsString('product@example.test', $link);
        $this->assertStringNotContainsString('BOOK2', $link);
        $this->get($link.'&extra=1')->assertForbidden();
        $this->get($link)->assertOk()->assertSee('Booked product')->assertSee('<strong>Bali Product</strong>', false)
            ->assertSee('name="name"', false)
            ->assertSee('type="radio" id="review-rating-5" name="rating" value="5"', false)
            ->assertSee('for="review-rating-1" aria-label="1 out of 5 stars"', false)
            ->assertDontSee('Booking Guest')->assertDontSee('product@example.test')
            ->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('Cache-Control', 'no-store, private');
        $this->post($link, ['rating' => 4, 'comment' => 'Great'])->assertSessionHasErrors('name');
        $this->assertMatchesRegularExpression('/id="review-rating-4"[^>]*checked/', $this->get($link)->getContent());
        $this->post($link, ['name' => 'Alice', 'rating' => 6, 'comment' => 'Great'])->assertSessionHasErrors('rating');
        $this->assertDatabaseCount('review_ratings', 0);
        $this->post($link, ['name' => 'Alice', 'rating' => 5, 'comment' => 'Great'])->assertRedirect($link);
        $this->post($link, ['name' => 'Bob', 'rating' => 4, 'comment' => 'Fun'])->assertRedirect($link);
        foreach (['Alice' => 'Great', 'Bob' => 'Fun'] as $name => $comment) {
            $this->assertDatabaseHas('review_ratings', [
                'booking_id' => 'BOOK2', 'product_code' => 'PRODUCT1', 'guest_name' => $name,
                'guest_email' => '', 'comments' => $comment, 'status' => 'active',
            ]);
        }
        $this->get('/en/mix-detail/bali-product')->assertOk()->assertSee('Alice')->assertSee('Bob');
        DB::table('reservations')->where('id', 2)->update(['code_service' => 'OTHER']);
        $this->get($link)->assertNotFound();
        $this->post($link, ['name' => 'Eve', 'rating' => 5, 'comment' => 'No'])->assertNotFound();
        $this->travel(31)->days();
        $this->get($shortLink)->assertNotFound();
        $this->get($link)->assertForbidden();
        $this->travelBack();
    }

    public function test_existing_and_participant_tour_links_open_separate_review_forms(): void
    {
        $admin = new User();
        $admin->id = 1;
        $admin->role = 'admin';
        $existing = $this->reviewLink();
        $this->get($existing)->assertOk()->assertSee('Write a Review')
            ->assertDontSee('name="name"', false)->assertDontSee('Make Booking');
        $response = $this->actingAs($admin)->post(route('pages.orders.participant-review-link', 1))->assertOk();
        preg_match('/<textarea id="participant-review-link"[^>]*>(.*?)<\\/textarea>/s', $response->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);
        auth()->logout();
        $link = $this->get(html_entity_decode($matches[1], ENT_QUOTES))->assertRedirect()->headers->get('Location');
        $this->get($link)->assertOk()->assertSee('Bali Tour')->assertSee('name="name"', false);
        $this->post($link, ['name' => 'Companion', 'rating' => 5, 'comment' => 'Lovely tour'])
            ->assertRedirect($link);
        $this->assertDatabaseHas('review_ratings', [
            'booking_id' => 'BOOK1', 'product_code' => 'TOUR1',
            'guest_name' => 'Companion', 'comments' => 'Lovely tour',
        ]);
        DB::table('reservations')->where('id', 1)->delete();
        $this->get($link)->assertNotFound();
    }

    public function test_order_short_link_opens_the_tour_review_form_for_the_guest(): void
    {
        $admin = new User();
        $admin->id = 1;
        $admin->role = 'admin';
        $response = $this->actingAs($admin)->post(route('pages.orders.review-link', 1))->assertOk();
        preg_match('/<textarea id="review-link"[^>]*>(.*?)<\\/textarea>/s', $response->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);
        $shortLink = html_entity_decode($matches[1], ENT_QUOTES);

        auth()->logout();
        $signedLink = $this->get($shortLink)->assertRedirect()->headers->get('Location');
        $this->get($signedLink)->assertOk()->assertSee('Write a Review');
        $this->post($signedLink, ['rating' => 5, 'comment' => 'Great tour'])
            ->assertRedirect($signedLink);
        $this->assertDatabaseHas('review_ratings', ['booking_id' => 'BOOK1', 'comments' => 'Great tour']);
        $this->get(route('tour_packages.detail', 'bali-tour'))->assertOk()
            ->assertSee('Great tour')->assertSee('5.0 (1)');

        $this->actingAs($admin)->get(route('pages.orders.detail', 1))
            ->assertOk()->assertSee('Great tour')->assertSee('Rating: 5 / 5');
        $this->delete(route('pages.orders.reviews.delete', ['order' => 1, 'review' => 1]))
            ->assertRedirect(route('pages.orders.detail', 1));
        $this->get(route('tour_packages.detail', 'bali-tour'))->assertOk()
            ->assertDontSee('Great tour')->assertSee('No reviews yet')->assertDontSee('5.0 (1)');
    }

    public function test_ambiguous_service_codes_cannot_generate_an_order_review_link(): void
    {
        DB::table('products')->insert([
        'code' => 'TOUR1', 'slug' => 'bali-product', 'product_name' => 'Bali Product',
        'lang' => 'en', 'price' => 25,
        ]);
        $admin = new User();
        $admin->id = 1;
        $admin->role = 'admin';
        $this->actingAs($admin)->get(route('pages.orders.detail', 1))
        ->assertOk()->assertSee('matches both a tour and a product')->assertDontSee('Create review link');
        $this->post(route('pages.orders.review-link', 1))->assertStatus(409);
    }

    public function test_product_itinerary_saves_references_notes_categories_and_photo_gallery(): void
    {
        DB::table('activities')->insert(['id' => 1, 'code' => 'ACT1', 'lang' => 'en', 'name' => 'Rafting', 'slug' => 'rafting']);
        DB::table('destinations')->insert(['id' => 2, 'code' => 'DST1', 'lang' => 'en', 'name' => 'Waterfall', 'slug' => 'waterfall']);
        DB::table('activity_fotos')->insert(['code' => 'ACT1', 'foto' => 'one.webp;two.webp;three.webp;four.webp;']);
        DB::table('destination_fotos')->insert(['code' => 'DST1', 'foto' => 'waterfall.webp;']);
        $admin = new User();
        $admin->id = 1;
        $admin->role = 'admin';
        $this->actingAs($admin)->post(route('products.store'), [
            'code' => '', 'product_name' => 'Bali Product', 'lang' => 'en', 'price' => 25,
            'tour_duration' => '3 hours', 'recommendation_badge' => 'popular',
            'discount_percent' => 5, 'discount_percent_2_3' => 10, 'discount_percent_4_plus' => 20,
            'meta_keyword' => ['Bali rafting', 'Ubud tour'],
            'parent_type' => ['EXISTING'], 'itinerary' => [
                ['reference' => 'activity:1', 'note' => 'Bring shoes; towel'],
                ['reference' => 'destination:2', 'note' => '<script>alert(1)</script>'],
            ],
        ])->assertRedirect(route('pages.products', 'all'));

        $product = DB::table('products')->where('slug', 'bali-product')->first();
        $this->assertSame(5, $product->discount_percent);
        $this->assertSame(10, $product->discount_percent_2_3);
        $this->assertSame(20, $product->discount_percent_4_plus);
        $items = json_decode($product->itinerary, true)['items'];
        $this->assertSame('activity:1', $items[0]['reference']);
        $this->assertSame('Bring shoes; towel', $items[0]['note']);
        $this->assertSame('destination:2', $items[1]['reference']);
        $this->assertSame('EXISTING;ACT1;', $product->parent_type);
        $this->assertSame('DST1;', $product->dst_type);
        $this->get(route('products.edit', $product->id))->assertOk()
            ->assertSee('activity:1', false)->assertSee('destination:2', false)
            ->assertSee('Bring shoes; towel');

        $response = $this->get(route('mix_packages.detail', 'bali-product'))->assertOk()
            ->assertSee('Estimated tour: 3 hours')->assertSee('Popular')
            ->assertSee('Bali rafting, Ubud tour')
            ->assertSee(route('activities.detail', 'rafting'))
            ->assertSee(route('destinations.detail', 'waterfall'))
            ->assertSee(asset('assets/img/activity/one.webp'))
            ->assertSee(asset('assets/img/activity/three.webp'))
            ->assertDontSee(asset('assets/img/activity/four.webp'))
            ->assertSee(asset('assets/img/destinasi/waterfall.webp'))
            ->assertSee('Bring shoes; towel')->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);

        $document = new \DOMDocument();
        @$document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);
        $activityPhotos = $xpath->query('//a[contains(concat(" ", normalize-space(@class), " "), " glightbox ") and @data-gallery="itinerary-0"]');
        $destinationPhotos = $xpath->query('//a[contains(concat(" ", normalize-space(@class), " "), " glightbox ") and @data-gallery="itinerary-1"]');
        $this->assertCount(3, $activityPhotos);
        $this->assertCount(1, $destinationPhotos);
        $this->assertSame(asset('assets/img/activity/one.webp'), $activityPhotos->item(0)->getAttribute('href'));
        $this->assertSame(asset('assets/img/destinasi/waterfall.webp'), $destinationPhotos->item(0)->getAttribute('href'));
    }

    public function test_product_form_can_select_an_existing_code_for_a_translation(): void
    {
        DB::table('products')->insert([
            'code' => 'PRODUCT1', 'slug' => 'bali-product', 'product_name' => 'Bali Product',
            'lang' => 'en', 'price' => 25,
        ]);
        $admin = new User();
        $admin->id = 1;
        $admin->role = 'admin';
        $this->actingAs($admin)->get(route('pages.products_add'))->assertOk()
            ->assertSee('Bali Product — PRODUCT1 (en)')
            ->assertSee('Generate a new code automatically')
            ->assertSee('Estimated Tour Duration')
            ->assertSee('Meta Keywords');

        $this->post(route('products.store'), [
            'code' => 'PRODUCT1', 'product_name' => 'Produk Bali', 'lang' => 'id', 'price' => 25,
            'tour_duration' => '5 hours', 'recommendation_badge' => 'top_pick',
            'meta_keyword' => ['Bali rafting', 'Ubud tour'],
        ])->assertRedirect(route('pages.products', 'all'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', [
            'code' => 'PRODUCT1', 'lang' => 'id', 'product_name' => 'Produk Bali',
            'tour_duration' => '5 hours', 'recommendation_badge' => 'top_pick',
            'meta_keyword' => 'Bali rafting, Ubud tour',
        ]);
        $this->get(route('products.edit', DB::table('products')->where('lang', 'id')->value('id')))
            ->assertOk()->assertSee('value="5 hours"', false)
            ->assertSee('value="Bali rafting"', false)
            ->assertSee('Top Pick');
    }

    public function test_product_photo_order_is_saved_and_retained_after_validation_error(): void
    {
        DB::table('products')->insert([
            'id' => 1, 'code' => 'PRD1', 'slug' => 'bali-tour', 'product_name' => 'Bali Tour',
            'lang' => 'en', 'price' => 100, 'product_foto' => 'first.webp;second.webp;third.webp;',
        ]);
        $admin = new User();
        $admin->id = 1;
        $admin->role = 'admin';
        $this->actingAs($admin);
        $data = [
            'id' => 1, 'code' => 'PRD1', 'product_name' => 'Bali Tour', 'lang' => 'en',
            'price' => 100, 'documents_present' => '1',
            'document' => ['third.webp', 'first.webp', 'second.webp'],
        ];
        $this->post(route('products.store'), $data)->assertRedirect(route('pages.products', 'all'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['id' => 1, 'product_foto' => 'third.webp;first.webp;second.webp;']);
        $this->get(route('mix_packages.detail', ['locale' => 'en', 'slug' => 'bali-tour']))
            ->assertOk()->assertSeeInOrder([
                mediaPhotoUrl('products', 'third.webp'),
                mediaPhotoUrl('products', 'first.webp'),
                mediaPhotoUrl('products', 'second.webp'),
            ]);

        $data['price'] = -1;
        $data['document'] = ['second.webp', 'third.webp', 'first.webp'];
        $this->from(route('products.edit', 1))->post(route('products.store'), $data)
            ->assertRedirect(route('products.edit', 1))->assertSessionHasErrors('price');
        $this->get(route('products.edit', 1))->assertOk()
            ->assertSee('["second.webp","third.webp","first.webp"]', false);
        $this->assertDatabaseHas('products', ['id' => 1, 'product_foto' => 'third.webp;first.webp;second.webp;']);
    }

    public function test_product_detail_recommends_related_then_area_and_popular_tours(): void
    {
        DB::table('destinations')->insert([
            ['code' => 'DST1', 'lang' => 'en', 'name' => 'First place', 'type' => 'ubud'],
            ['code' => 'DST2', 'lang' => 'en', 'name' => 'Second place', 'type' => 'ubud'],
        ]);
        $addProduct = function (string $code, string $name, array $attributes = []) {
            DB::table('products')->insert(array_merge([
                'code' => $code, 'slug' => strtolower($code), 'product_name' => $name,
                'lang' => 'en', 'price' => 100,
            ], $attributes));
        };
        $addProduct('CURRENT', 'Current Tour', ['dst_type' => 'DST1;']);
        $addProduct('CURRENT', 'Tur Saat Ini', ['slug' => 'saat-ini', 'lang' => 'id', 'dst_type' => 'DST1;']);
        $addProduct('OTHER', 'Other Tour');
        $addProduct('POPULAR', 'Popular Tour', ['recommendation_badge' => 'popular']);
        $addProduct('AREA', 'Area Tour', ['dst_type' => 'DST2;']);
        $addProduct('MATCH', 'Matching Tour', ['dst_type' => 'DST1;', 'tour_duration' => '5 hours']);
        $addProduct('HIDDEN', 'Hidden Tour', ['dst_type' => 'DST1;', 'is_visible' => false]);
        $addProduct('FOREIGN', 'Foreign Tour', ['dst_type' => 'DST1;', 'lang' => 'id']);
        $addProduct('NOSLUG', 'No Slug Tour', ['dst_type' => 'DST1;', 'slug' => '']);

        $this->get('/en/mix-detail/current')->assertOk()
            ->assertViewHas('recommendedProducts', fn ($products) => $products->pluck('code')->all() === ['MATCH', 'AREA', 'POPULAR', 'OTHER'])
            ->assertSeeInOrder(['Guest Reviews', 'More Tours for You', 'Matching Tour', 'Area Tour', 'Popular Tour', 'Other Tour'])
            ->assertSee('5 hours')
            ->assertDontSee('Hidden Tour')
            ->assertDontSee('Foreign Tour')
            ->assertDontSee('No Slug Tour');

        $this->get('/id/mix-detail/saat-ini')->assertOk()
            ->assertViewHas('recommendedProducts', fn ($products) => $products->pluck('code')->all() === ['FOREIGN'])
            ->assertSee('Tour Lainnya untuk Anda')
            ->assertSee('Foreign Tour')
            ->assertDontSee('Matching Tour');
    }

    public function test_product_recommendations_hide_when_no_other_visible_tours_exist(): void
    {
        DB::table('products')->insert([
            ['code' => 'CURRENT', 'slug' => 'current', 'product_name' => 'Current Tour', 'lang' => 'en', 'price' => 100],
            ['code' => 'CURRENT', 'slug' => 'sekarang', 'product_name' => 'Tur Saat Ini', 'lang' => 'id', 'price' => 100],
        ]);

        $this->get('/en/mix-detail/current')->assertOk()->assertDontSee('More Tours for You');
        $this->get('/id/mix-detail/sekarang')->assertOk()->assertDontSee('Tour Lainnya untuk Anda');
    }

    public function test_custom_price_ranges_are_shared_and_overlaps_are_rejected(): void
    {
        DB::table('products')->insert([
            ['code' => 'PRD1', 'slug' => 'bali-tour', 'product_name' => 'Bali Tour', 'lang' => 'en', 'price' => 100],
            ['code' => 'PRD1', 'slug' => 'tur-bali', 'product_name' => 'Tur Bali', 'lang' => 'id', 'price' => 100],
        ]);
        $admin = new User();
        $admin->id = 1;
        $admin->role = 'admin';
        $this->actingAs($admin);
        $data = [
            'id' => 1, 'code' => 'PRD1', 'product_name' => 'Bali Tour', 'lang' => 'en', 'price' => 100,
            'price_tiers_present' => '1',
            'price_tiers' => [
                ['min_travelers' => 5, 'max_travelers' => '', 'price' => '60.00', 'discount' => 25],
                ['min_travelers' => 2, 'max_travelers' => 3, 'price' => '80.00', 'discount' => 10],
            ],
        ];
        $this->post(route('products.store'), $data)->assertRedirect(route('pages.products', 'all'))->assertSessionHasNoErrors();
        $products = DB::table('products')->where('code', 'PRD1')->orderBy('id')->get();
        $this->assertSame($products[0]->price_tiers, $products[1]->price_tiers);
        $tiers = json_decode($products[0]->price_tiers, true);
        $this->assertSame(2, $tiers[0]['min_travelers']);
        $this->assertNull($tiers[1]['max_travelers']);
        $this->get(route('products.edit', 1))->assertOk()->assertSee('value="80.00"', false);
        $this->get(route('mix_packages.detail', ['locale' => 'en', 'slug' => 'bali-tour']))
            ->assertOk()->assertSee('"min":5,"max":99999', false)->assertSee('"unit":45', false);
        $this->get(route('tour_packages', ['locale' => 'en']))->assertOk()
            ->assertSee('data-price="45"', false);

        $data['price_tiers'][0]['min_travelers'] = 3;
        $this->from(route('products.edit', 1))->post(route('products.store'), $data)
            ->assertSessionHasErrors('price_tiers');
        $this->assertSame($products[0]->price_tiers, DB::table('products')->where('id', 1)->value('price_tiers'));

        DB::table('products')->where('id', 2)->delete();
        $this->post(route('products.store'), [
            'code' => 'PRD1', 'product_name' => 'Tur Bali', 'lang' => 'id', 'price' => 100,
            'price_tiers_present' => '1',
        ])->assertRedirect(route('pages.products', 'all'))->assertSessionHasNoErrors();
        $this->assertSame($products[0]->price_tiers, DB::table('products')->where('code', 'PRD1')->where('lang', 'id')->value('price_tiers'));

        $data['price_tiers'] = [];
        $this->post(route('products.store'), $data)->assertRedirect(route('pages.products', 'all'));
        $this->assertSame(['[]'], DB::table('products')->where('code', 'PRD1')->pluck('price_tiers')->unique()->values()->all());
    }

    public function test_product_detail_displays_localized_visible_tour_category_links(): void
    {
        DB::table('products')->insert([
            ['code' => 'P1', 'slug' => 'sunny-trip', 'product_name' => 'Sunny Trip', 'lang' => 'en', 'price' => 25, 'is_visible' => true, 'meta_keyword' => 'Beach & Sea; Ubud'],
            ['code' => 'P2', 'slug' => 'jungle-trip', 'product_name' => 'Jungle Trip', 'lang' => 'en', 'price' => 30, 'is_visible' => true, 'meta_keyword' => 'ubud, Jungle'],
            ['code' => 'P3', 'slug' => 'hidden-trip', 'product_name' => 'Hidden Trip', 'lang' => 'en', 'price' => 30, 'is_visible' => false, 'meta_keyword' => 'Secret Tag'],
            ['code' => 'P4', 'slug' => 'wisata-lokal', 'product_name' => 'Wisata Lokal', 'lang' => 'id', 'price' => 30, 'is_visible' => true, 'meta_keyword' => 'Budaya'],
        ]);

        $response = $this->get(route('mix_packages.detail', ['locale' => 'en', 'slug' => 'sunny-trip']))
            ->assertOk()
            ->assertSee('Tour Categories')
            ->assertSee('bi bi-tag-fill', false)
            ->assertSee('href="'.e(route('tour_packages', ['locale' => 'en', 'tag' => 'Beach & Sea'])).'"', false)
            ->assertSee('Jungle')
            ->assertDontSee('Secret Tag')
            ->assertDontSee('Budaya')
            ->assertDontSee('Things to do in Bali');
        $this->assertSame(1, substr_count($response->getContent(), '> Ubud</a>'));

        $this->get(route('tour_packages', ['locale' => 'en', 'tag' => 'Beach & Sea']))
            ->assertOk()->assertSee('Sunny Trip')->assertDontSee('Jungle Trip');

        $this->get(route('mix_packages.detail', ['locale' => 'id', 'slug' => 'wisata-lokal']))
            ->assertOk()->assertSee('Kategori Tur')->assertSee('Budaya')->assertDontSee('Secret Tag');
    }

    public function test_product_detail_omits_tour_categories_when_no_tags_exist(): void
    {
        DB::table('products')->insert([
            'code' => 'P1', 'slug' => 'no-tags', 'product_name' => 'No Tags',
            'lang' => 'en', 'price' => 25,
        ]);

        $this->get(route('mix_packages.detail', ['locale' => 'en', 'slug' => 'no-tags']))
            ->assertOk()->assertDontSee('Tour Categories');
    }

    public function test_product_visibility_can_be_toggled_and_unpublished_products_are_hidden(): void
    {
        $admin = new User();
        $admin->id = 1;
        $admin->role = 'admin';

        $this->actingAs($admin)->post(route('products.store'), [
            'code' => '', 'product_name' => 'Hidden Product', 'lang' => 'en', 'price' => 25,
            'is_visible' => '0',
        ])->assertRedirect(route('pages.products', 'all'));

        $product = DB::table('products')->where('slug', 'hidden-product')->first();
        $this->assertSame(0, (int) $product->is_visible);
        $this->get(route('products.edit', $product->id))->assertOk()
            ->assertSee('value="0" selected', false);
        $this->get(route('tour_packages', ['locale' => 'en']))->assertOk()->assertDontSee('Hidden Product');
        $this->get(route('mix_packages.detail', ['locale' => 'en', 'slug' => 'hidden-product']))->assertNotFound();

        $this->post(route('products.store'), [
            'id' => $product->id, 'code' => $product->code, 'product_name' => $product->product_name,
            'lang' => 'en', 'price' => 25, 'is_visible' => '1',
        ])->assertRedirect(route('pages.products', 'all'));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_visible' => 1]);
        $this->get(route('mix_packages.detail', ['locale' => 'en', 'slug' => 'hidden-product']))
            ->assertOk()->assertSee('Hidden Product');
    }

    public function test_product_translation_rejects_duplicate_language_and_unknown_codes(): void
    {
        DB::table('products')->insert([
            'code' => 'PRODUCT1', 'slug' => 'bali-product', 'product_name' => 'Bali Product',
            'lang' => 'en', 'price' => 25,
        ]);
        $data = ['code' => 'PRODUCT1', 'product_name' => 'Duplicate', 'lang' => 'en', 'price' => 25];
        $this->from(route('pages.products_add'))->post(route('products.store'), $data)->assertSessionHasErrors('code');
        $data['code'] = 'UNKNOWN';
        $data['lang'] = 'id';
        $this->from(route('pages.products_add'))->post(route('products.store'), $data)->assertSessionHasErrors('code');
        $this->assertDatabaseCount('products', 1);
    }

    public function test_legacy_itinerary_is_preserved_and_invalid_references_are_rejected(): void
    {
        DB::table('products')->insert([
            'id' => 1, 'code' => 'PRODUCT1', 'slug' => 'bali-product', 'product_name' => 'Bali Product',
            'lang' => 'en', 'price' => 25, 'itinerary' => 'Old <strong>stop</strong>;Pickup',
            'product_des' => 'Description', 'product_foto' => 'product.webp;', 'parent_type' => '', 'dst_type' => '',
        ]);
        DB::table('activities')->insert(['id' => 1, 'code' => 'ACT1', 'lang' => 'en', 'name' => 'Rafting', 'slug' => 'rafting']);
        $admin = new User();
        $admin->id = 1;
        $admin->role = 'admin';
        $this->actingAs($admin)->get(route('products.edit', 1))->assertOk()
            ->assertSee('Old &lt;strong&gt;stop&lt;/strong&gt;', false)->assertSee('Pickup');
        $data = [
            'id' => 1, 'code' => 'PRODUCT1', 'product_name' => 'Bali Product', 'lang' => 'en', 'price' => 25,
            'document' => ['product.webp'], 'itinerary' => [
                ['reference' => 'activity:1', 'note' => 'Old <strong>stop</strong>'],
                ['reference' => '', 'note' => 'Pickup'],
            ],
        ];
        $this->post(route('products.store'), $data)->assertRedirect(route('pages.products', 'all'));
        $this->get(route('mix_packages.detail', 'bali-product'))->assertOk()
            ->assertSee('Old <strong>stop</strong>', false)->assertSee('Pickup');
        $stored = DB::table('products')->where('id', 1)->value('itinerary');
        $data['itinerary'][0]['reference'] = 'activity:999';
        $this->from(route('products.edit', 1))->post(route('products.store'), $data)
            ->assertRedirect(route('products.edit', 1))->assertSessionHasErrors('itinerary.0.reference');
        $this->assertSame($stored, DB::table('products')->where('id', 1)->value('itinerary'));
    }
}
