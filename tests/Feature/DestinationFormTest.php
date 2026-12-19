<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DestinationFormTest extends TestCase
{
    public function test_destination_photo_order_is_saved_restored_and_shared_with_translations(): void
    {
        config(['filesystems.media_disk' => 'media-local']);
        $disk = \Mockery::mock();
        $disk->shouldReceive('fileExists')->andReturn(true);
        Storage::shouldReceive('disk')->with('media-local')->andReturn($disk);

        $id = DB::table('destinations')->insertGetId([
            'code' => 'DST1', 'name' => 'Beach', 'slug' => 'beach', 'lang' => 'en',
            'type' => 'south', 'deskripsi' => '',
        ]);
        DB::table('destination_fotos')->insert(['code' => 'DST1', 'foto' => 'first.webp;second.webp;third.webp;']);
        $data = [
            'id' => $id, 'code' => 'DST1', 'name' => 'Beach', 'slug' => 'beach',
            'lang' => 'en', 'type' => ['south'], 'documents_present' => '1',
            'document' => ['third.webp', 'first.webp', 'second.webp'],
        ];
        $this->post(route('destinasi.store'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('destination_fotos', ['code' => 'DST1', 'foto' => 'third.webp;first.webp;second.webp;']);

        $translation = array_merge($data, [
            'id' => '', 'name' => 'Pantai', 'slug' => 'pantai', 'lang' => 'id',
            'document' => ['second.webp', 'third.webp'],
        ]);
        $this->post(route('destinasi.store'), $translation)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('destination_fotos', ['code' => 'DST1', 'foto' => 'second.webp;third.webp;first.webp;']);

        $data['type'] = ['invalid'];
        $data['document'] = ['first.webp', 'third.webp', 'second.webp'];
        $edit = route('destinasi.edit', ['id' => $id]);
        $this->from($edit)->post(route('destinasi.store'), $data)->assertSessionHasErrors('type.0');
        $this->get($edit)->assertOk()->assertSee('["first.webp","third.webp","second.webp"]', false)
            ->assertSeeInOrder(['black/js/admin-photo-order.js', 'setupAdminPhotoOrder']);
        $this->assertDatabaseHas('destination_fotos', ['code' => 'DST1', 'foto' => 'second.webp;third.webp;first.webp;']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('destinations', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('name');
            $table->string('slug');
            $table->string('lang');
            $table->string('type');
            $table->text('deskripsi')->nullable();
            $table->boolean('show_on_home')->default(false);
            $table->boolean('is_home_featured')->default(false);
            $table->string('meta_title', 70)->nullable();
            $table->string('meta_keyword', 500)->nullable();
            $table->string('meta_description', 160)->nullable();
            $table->timestamps();
            $table->unique(['code', 'lang']);
            $table->unique(['slug', 'lang']);
        });
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_visible')->default(true);
            $table->string('code');
            $table->string('product_name');
            $table->string('slug');
            $table->string('lang');
            $table->decimal('price', 12, 2)->default(0);
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->unsignedTinyInteger('discount_percent_2_3')->default(0);
            $table->unsignedTinyInteger('discount_percent_4_plus')->default(0);
            $table->json('price_tiers')->nullable();
            $table->text('product_foto')->nullable();
            $table->text('dst_type')->nullable();
            $table->text('parent_type')->nullable();
            $table->text('itinerary')->nullable();
            $table->string('tour_duration')->nullable();
            $table->string('recommendation_badge')->nullable();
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
        Schema::create('destination_fotos', function (Blueprint $table) {
            $table->string('code')->unique();
            $table->text('foto');
            $table->timestamps();
        });

        Schema::create('review_ratings', function (Blueprint $table) {
            $table->id();
            $table->string('product_code');
            $table->integer('star_rating');
            $table->string('status');
        });

        $admin = new User();
        $admin->id = 1;
        $admin->role = 'admin';
        $this->actingAs($admin);
    }

    public function test_destination_form_supports_translation_codes_and_seo_metadata(): void
    {
        $this->get(route('pages.destinasi_add'))->assertOk()
            ->assertSee('SEO settings')->assertSee('Generate a new code automatically')
            ->assertSee('Home display');

        $this->post(route('destinasi.store'), [
            'name' => 'Bali Beach', 'slug' => '', 'lang' => 'en', 'type' => 'south',
            'deskripsi' => '<p>Visit a beautiful Bali beach.</p>',
            'meta_title' => 'Best Bali Beaches', 'meta_keyword' => 'Bali beach, Bali travel',
            'meta_description' => 'Discover beautiful beaches in Bali.',
            'document' => [],
        ])->assertRedirect(route('pages.destinasi'))->assertSessionHasNoErrors();

        $english = DB::table('destinations')->where('lang', 'en')->first();
        $this->assertSame('bali-beach', $english->slug);
        $this->assertStringStartsWith('DST-', $english->code);
        $this->assertDatabaseHas('destinations', [
            'code' => $english->code, 'meta_title' => 'Best Bali Beaches',
            'meta_keyword' => 'Bali beach, Bali travel',
            'meta_description' => 'Discover beautiful beaches in Bali.',
        ]);

        DB::table('destination_fotos')->where('code', $english->code)->update(['foto' => 'beach.webp;']);
        $this->post(route('destinasi.store'), [
            'code' => $english->code, 'name' => 'Pantai Bali', 'slug' => 'Pantai Bali',
            'lang' => 'id', 'type' => 'south', 'deskripsi' => '<p>Kunjungi pantai Bali.</p>',
            'document' => [],
        ])->assertRedirect(route('pages.destinasi'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('destinations', ['code' => $english->code, 'lang' => 'id']);
        $this->assertDatabaseHas('destination_fotos', ['code' => $english->code, 'foto' => 'beach.webp;']);
    }

    public function test_destination_detail_outputs_saved_seo_fields_and_translation_links(): void
    {
        DB::table('destinations')->insert([
            'code' => 'DST1', 'name' => 'Bali Beach', 'slug' => 'bali-beach', 'lang' => 'en',
            'type' => 'south', 'deskripsi' => '<p>Sunny beach destination.</p>',
            'meta_title' => 'Best Bali Beaches', 'meta_keyword' => 'Bali beach',
            'meta_description' => 'Find the best beaches in Bali.',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('destinations')->insert([
            'code' => 'DST1', 'name' => 'Pantai Bali', 'slug' => 'pantai-bali', 'lang' => 'id',
            'type' => 'south', 'deskripsi' => '<p>Pantai indah di Bali.</p>',
            'meta_title' => 'Pantai Terbaik Bali', 'meta_keyword' => 'pantai Bali',
            'meta_description' => 'Temukan pantai terbaik di Bali.',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('destination_fotos')->insert([
            'code' => 'DST1', 'foto' => 'beach.webp;', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get(route('destinations.detail', ['locale' => 'en', 'slug' => 'bali-beach']))
            ->assertOk()->assertSee('<title>Best Bali Beaches</title>', false)
            ->assertSee('name="description" content="Find the best beaches in Bali."', false)
            ->assertSee('hreflang="id"')->assertSee('/id/destinations/pantai-bali');
    }

    public function test_destination_detail_separates_itinerary_products_from_area_recommendations(): void
    {
        foreach ([['DST1', 'bali-beach', 'south;ubud'], ['DST2', 'bali-cliff', 'south'], ['DST3', 'bali-lake', 'north']] as [$code, $slug, $type]) {
            DB::table('destinations')->insert([
                'code' => $code, 'name' => ucfirst($slug), 'slug' => $slug, 'lang' => 'en',
                'type' => $type, 'deskripsi' => '<p>Sunny.</p>', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('destination_fotos')->insert([
            'code' => 'DST1', 'foto' => 'beach.webp;', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $itinerary = json_encode(['format' => 'product_itinerary_v1', 'items' => [
            ['reference' => 'destination:1', 'note' => '', 'legacy_html' => false],
        ]]);
        foreach ([
            ['P1', 'Beach Tour', 'DST1;', $itinerary, 'a.webp;b.webp;'],
            ['P2', 'Cliff Tour', 'DST2;', null, 'p.webp;'],
            ['P3', 'Lake Tour', 'DST3;', null, 'p.webp;'],
            ['P4', 'Category Only Tour', 'DST1;', null, 'p.webp;'],
        ] as [$code, $name, $destinations, $items, $photos]) {
            DB::table('products')->insert([
                'code' => $code, 'product_name' => $name, 'slug' => strtolower($code), 'lang' => 'en',
                'price' => 100, 'product_foto' => $photos, 'dst_type' => $destinations, 'itinerary' => $items,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('products')->insert([
            'code' => 'P5', 'product_name' => 'Hidden Tour', 'slug' => 'p5', 'lang' => 'en',
            'price' => 100, 'product_foto' => 'p.webp;', 'dst_type' => 'DST1;', 'is_visible' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->get(route('destinations.detail', ['locale' => 'en', 'slug' => 'bali-beach']))
            ->assertOk()->assertSee('Featured in these tours')->assertSee('More Tours in')->assertSee('This Area')
            ->assertSee('Beach Tour')->assertSee('Cliff Tour')->assertSee('Category Only Tour')
            ->assertDontSee('Lake Tour')->assertDontSee('Hidden Tour')->assertSee('South Bali')
            ->assertSee('a.webp')->assertSee('b.webp')->assertSee('1 / 2');
        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, 'class="place-itinerary-products"'));
        $this->assertSame(2, substr_count($html, 'class="tour-card"'));
    }

    public function test_destination_detail_preserves_rich_content_and_handles_photo_counts(): void
    {
        DB::table('destinations')->insert([
            'code' => 'DST1', 'name' => 'Bali Beach', 'slug' => 'bali-beach', 'lang' => 'en',
            'type' => 'south', 'deskripsi' => '<h3>Explore</h3><p>First paragraph.</p><ul><li>Second section</li></ul>',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('destination_fotos')->insert([
            'code' => 'DST1', 'foto' => 'beach.webp;', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get(route('destinations.detail', ['locale' => 'en', 'slug' => 'bali-beach']))
            ->assertOk()
            ->assertSee('<h3>Explore</h3><p>First paragraph.</p><ul><li>Second section</li></ul>', false)
            ->assertSee('beach.webp')
            ->assertDontSee('carousel-control-next');

        DB::table('destination_fotos')->where('code', 'DST1')->update(['foto' => 'beach.webp;sunset.webp;']);
        $this->get(route('destinations.detail', ['locale' => 'en', 'slug' => 'bali-beach']))
            ->assertOk()->assertSee('sunset.webp')->assertSee('carousel-control-next');

        DB::table('destination_fotos')->where('code', 'DST1')->update(['foto' => '']);
        $this->get(route('destinations.detail', ['locale' => 'en', 'slug' => 'bali-beach']))
            ->assertOk()->assertSee('place-detail-layout--no-gallery')->assertDontSee('id="destinationCarousel"', false);
    }

    public function test_destination_rejects_duplicate_translation_language(): void
    {
        DB::table('destinations')->insert([
            'code' => 'DST1', 'name' => 'Bali Beach', 'slug' => 'bali-beach', 'lang' => 'en',
            'type' => 'south', 'deskripsi' => '', 'meta_title' => '', 'meta_keyword' => '',
            'meta_description' => '', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->from(route('pages.destinasi_add'))->post(route('destinasi.store'), [
            'code' => 'DST1', 'name' => 'Duplicate', 'slug' => 'duplicate', 'lang' => 'en',
            'type' => 'south', 'document' => [],
        ])->assertSessionHasErrors('code');

        $this->assertDatabaseCount('destinations', 1);
    }

    public function test_admin_can_choose_one_featured_and_multiple_additional_destinations_per_language(): void
    {
        $this->post(route('destinasi.store'), [
            'name' => 'Pantai Selatan', 'slug' => 'pantai-selatan', 'lang' => 'id',
            'type' => 'south', 'home_display' => 'featured',
        ])->assertRedirect(route('pages.destinasi'))->assertSessionHasNoErrors();
        $first = DB::table('destinations')->where('slug', 'pantai-selatan')->first();

        $this->post(route('destinasi.store'), [
            'name' => 'Ubud', 'slug' => 'ubud', 'lang' => 'id',
            'type' => 'ubud', 'home_display' => 'featured',
        ])->assertRedirect(route('pages.destinasi'))->assertSessionHasNoErrors();
        $second = DB::table('destinations')->where('slug', 'ubud')->first();

        $this->post(route('destinasi.store'), [
            'name' => 'Kintamani', 'slug' => 'kintamani', 'lang' => 'id',
            'type' => 'kintamani', 'home_display' => 'additional',
        ])->assertRedirect(route('pages.destinasi'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('destinations', [
            'id' => $first->id, 'show_on_home' => true, 'is_home_featured' => false,
        ]);
        $this->assertDatabaseHas('destinations', [
            'id' => $second->id, 'show_on_home' => true, 'is_home_featured' => true,
        ]);
        $this->assertDatabaseHas('destinations', [
            'slug' => 'kintamani', 'show_on_home' => true, 'is_home_featured' => false,
        ]);
        $this->assertDatabaseCount('destinations', 3);
    }

    public function test_admin_destination_table_searches_and_filters_by_language(): void
    {
        foreach ([
            ['code' => 'DST1', 'name' => 'Bali Beach', 'slug' => 'bali-beach', 'lang' => 'en'],
            ['code' => 'DST1', 'name' => 'Pantai Bali', 'slug' => 'pantai-bali', 'lang' => 'id'],
        ] as $destination) {
            DB::table('destinations')->insert($destination + [
                'type' => 'south', 'deskripsi' => 'Beach destination',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->get(route('pages.destinasi', ['q' => 'Pantai', 'lang' => 'id']))
            ->assertOk()->assertSee('Pantai Bali')->assertDontSee('Bali Beach')
            ->assertSee('name="q"', false)->assertSee('value="Pantai"', false)
            ->assertSee('name="lang"', false);
    }

    public function test_admin_destination_table_groups_translations_and_shows_photos_and_actions(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            DB::table('destinations')->insert([
                'code' => sprintf('DST%02d', $i), 'name' => 'Beach '.$i, 'slug' => 'beach-'.$i, 'lang' => 'en',
                'type' => 'south', 'show_on_home' => $i === 10, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('destinations')->insert([
            'code' => 'DST10', 'name' => 'Pantai 10', 'slug' => 'pantai-10', 'lang' => 'id',
            'type' => 'south', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('destination_fotos')->insert([
            'code' => 'DST10', 'foto' => ' ; first.webp;second.webp', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $english = DB::table('destinations')->where('code', 'DST10')->where('lang', 'en')->first();

        $response = $this->get(route('pages.destinasi'))->assertOk()
            ->assertSeeInOrder(['Code: DST10', 'Beach 10', 'Pantai 10'])
            ->assertDontSee('Beach 11')
            ->assertSee(mediaPhotoUrl('destinasi', 'first.webp'))->assertDontSee('second.webp')
            ->assertSee('Additional')
            ->assertSee(route('destinasi.edit', ['type' => 'edit', 'id' => $english->id]))
            ->assertSee(route('destinasi.edit', ['type' => 'copy', 'id' => $english->id]));
        $this->assertSame(11, $response->viewData('pagination')->total());
        $this->get(route('pages.destinasi', ['page' => 2]))->assertOk()->assertSee('Beach 11')->assertDontSee('Pantai 10');
        $this->get(route('pages.destinasi', ['perPage' => 25]))->assertOk()->assertSee('Beach 11')->assertSee('Pantai 10');
        $this->get(route('pages.destinasi', ['q' => 'Pantai']))->assertOk()
            ->assertSee('Beach 10')->assertSee('Pantai 10')->assertDontSee('Beach 11');
        $this->get(route('pages.destinasi', ['q' => 'Pantai', 'lang' => 'id']))->assertOk()
            ->assertSee('Pantai 10')->assertDontSee('Beach 10');

        $document = new \DOMDocument();
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $this->assertSame(2, $xpath->query('//div[@class="products-thumbnail"]/img')->length);
        $this->assertSame(9, $xpath->query('//div[@class="products-thumbnail"]/i')->length);
    }
}
