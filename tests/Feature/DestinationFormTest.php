<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DestinationFormTest extends TestCase
{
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
            $table->string('code');
            $table->string('product_name');
            $table->string('slug');
            $table->string('lang');
            $table->decimal('price', 12, 2)->default(0);
            $table->text('product_foto')->nullable();
            $table->text('dst_type')->nullable();
            $table->text('parent_type')->nullable();
            $table->text('itinerary')->nullable();
            $table->string('tour_duration')->nullable();
            $table->string('recommendation_badge')->nullable();
            $table->timestamps();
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

        $response = $this->get(route('destinations.detail', ['locale' => 'en', 'slug' => 'bali-beach']))
            ->assertOk()->assertSee('Featured in these tours')->assertSee('More Tours in')->assertSee('This Area')
            ->assertSee('Beach Tour')->assertSee('Cliff Tour')->assertSee('Category Only Tour')
            ->assertDontSee('Lake Tour')->assertSee('South Bali')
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
}
