<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TravelGuideTest extends TestCase
{
    public function test_guide_photo_order_is_saved_and_restored_after_validation_errors(): void
    {
        config(['filesystems.media_disk' => 'media-local']);
        $disk = \Mockery::mock();
        $disk->shouldReceive('fileExists')->andReturn(true);
        Storage::shouldReceive('disk')->with('media-local')->andReturn($disk);

        $id = DB::table('travel_guides')->insertGetId([
            'code' => 'GUIDE1', 'title' => 'Bali Tips', 'slug' => 'bali-tips', 'lang' => 'en',
            'content' => 'Tips', 'photos' => 'first.webp;second.webp;third.webp;',
        ]);
        $data = [
            'id' => $id, 'code' => 'GUIDE1', 'title' => 'Bali Tips', 'slug' => 'bali-tips',
            'lang' => 'en', 'content' => 'Tips', 'photos_present' => '1',
            'photos' => ['third.webp', 'first.webp', 'second.webp'],
        ];
        $this->post(route('travel-guide.store'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('travel_guides', ['id' => $id, 'photos' => 'third.webp;first.webp;second.webp;']);

        $data['title'] = '';
        $data['photos'] = ['second.webp', 'third.webp', 'first.webp'];
        $edit = route('travel-guide.edit', $id);
        $this->from($edit)->post(route('travel-guide.store'), $data)->assertSessionHasErrors('title');
        $this->get($edit)->assertOk()->assertSee('["second.webp","third.webp","first.webp"]', false)
            ->assertSeeInOrder(['black/js/admin-photo-order.js', 'setupAdminPhotoOrder']);
        $this->assertDatabaseHas('travel_guides', ['id' => $id, 'photos' => 'third.webp;first.webp;second.webp;']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('travel_guides', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100);
            $table->string('title');
            $table->string('slug');
            $table->string('lang', 2);
            $table->longText('content');
            $table->unsignedBigInteger('read_count')->default(0);
            $table->json('tags')->nullable();
            $table->longText('photos')->nullable();
            $table->string('meta_title', 70)->nullable();
            $table->string('meta_description', 160)->nullable();
            $table->string('meta_keywords', 500)->nullable();
            $table->timestamps();
            $table->unique(['code', 'lang']);
            $table->unique(['slug', 'lang']);
        });

        $admin = new User();
        $admin->id = 1;
        $admin->role = 'admin';
        $this->actingAs($admin);
    }

    public function test_admin_list_groups_translations_and_filters_articles(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            DB::table('travel_guides')->insert([
                'code' => sprintf('GUIDE%02d', $i), 'title' => 'Guide '.$i, 'slug' => 'guide-'.$i,
                'lang' => 'en', 'content' => 'Content', 'photos' => $i === 10 ? 'first.webp;second.webp' : null,
            ]);
        }
        DB::table('travel_guides')->insert([
            'code' => 'GUIDE10', 'title' => 'Panduan 10', 'slug' => 'panduan-10',
            'lang' => 'id', 'content' => 'Content',
        ]);

        $response = $this->get(route('pages.travel-guide', ['perPage' => 10]))->assertOk()
            ->assertSeeInOrder(['Code: GUIDE10', 'Guide 10', 'Panduan 10'])
            ->assertSee(mediaPhotoUrl('travel-guide', 'first.webp'))->assertDontSee('second.webp')
            ->assertDontSee('Guide 11');
        $this->assertSame(11, $response->viewData('pagination')->total());
        $this->get(route('pages.travel-guide', ['perPage' => 10, 'page' => 2]))->assertOk()->assertSee('Guide 11');
        $this->get(route('pages.travel-guide', ['q' => 'Panduan']))->assertOk()
            ->assertSee('Guide 10')->assertSee('Panduan 10')->assertDontSee('Guide 11');
        $this->get(route('pages.travel-guide', ['q' => 'Panduan', 'lang' => 'id']))->assertOk()
            ->assertSee('Panduan 10')->assertDontSee('Guide 10');
    }

    public function test_admin_can_create_two_language_articles_under_one_code_and_public_pages_use_seo_fields(): void
    {
        $this->get(route('pages.travel-guide_add'))->assertOk()
            ->assertSee('SEO settings')->assertSee('Search result preview');

        $this->post(route('travel-guide.store'), [
            'title' => 'Bali Travel Tips', 'slug' => 'Bali Travel Tips', 'lang' => 'en',
            'content' => '<p>Plan your Bali trip.</p><p><a href="https://example.com">More tips</a></p>',
            'meta_title' => 'Best Bali Travel Tips', 'meta_description' => 'Helpful advice for planning a trip to Bali.',
            'meta_keywords' => 'Bali travel, Bali tips',
            'photos' => [],
        ])->assertRedirect(route('pages.travel-guide'))->assertSessionHasNoErrors();

        $english = DB::table('travel_guides')->where('lang', 'en')->first();
        $this->assertSame('bali-travel-tips', $english->slug);
        $this->assertStringStartsWith('GUIDE-', $english->code);

        $this->post(route('travel-guide.store'), [
            'code' => $english->code, 'title' => 'Tips Wisata Bali', 'slug' => 'Tips Wisata Bali', 'lang' => 'id',
            'content' => '<p>Rencanakan perjalanan ke Bali.</p>', 'meta_title' => 'Tips Wisata Bali',
            'meta_description' => 'Saran bermanfaat untuk merencanakan perjalanan ke Bali.',
        ])->assertRedirect(route('pages.travel-guide'))->assertSessionHasNoErrors();

        $this->get(route('travel_guides.detail', ['locale' => 'en', 'slug' => $english->slug]))
            ->assertOk()->assertSee('<title>Best Bali Travel Tips</title>', false)
            ->assertSee('name="description" content="Helpful advice for planning a trip to Bali."', false)
            ->assertSee('href="https://example.com"', false)
            ->assertSee('hreflang="id"');
        $this->assertDatabaseHas('travel_guides', [
            'code' => $english->code, 'lang' => 'id', 'slug' => 'tips-wisata-bali',
        ]);
    }

    public function test_admin_rejects_duplicate_translation_language_and_slug(): void
    {
        DB::table('travel_guides')->insert([
            'code' => 'GUIDE1', 'title' => 'Bali Tips', 'slug' => 'bali-tips', 'lang' => 'en',
            'content' => '<p>Tips</p>', 'meta_title' => '', 'meta_description' => '', 'meta_keywords' => '',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->from(route('pages.travel-guide_add'))->post(route('travel-guide.store'), [
            'code' => 'GUIDE1', 'title' => 'Duplicate', 'slug' => 'another-slug', 'lang' => 'en',
            'content' => '<p>Duplicate</p>',
        ])->assertSessionHasErrors('code');

        $this->from(route('pages.travel-guide_add'))->post(route('travel-guide.store'), [
            'code' => '', 'title' => 'Duplicate Slug', 'slug' => 'bali-tips', 'lang' => 'en',
            'content' => '<p>Duplicate slug</p>',
        ])->assertSessionHasErrors('slug');

        $this->assertDatabaseCount('travel_guides', 1);
    }

    public function test_public_travel_guide_shows_reading_time_and_increments_read_count(): void
    {
        DB::table('travel_guides')->insert([
            'code' => 'GUIDE1', 'title' => 'Panduan Bali', 'slug' => 'panduan-bali', 'lang' => 'id',
            'content' => '<p>'.str_repeat('kata ', 200).'</p>', 'read_count' => 5,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get(route('travel_guides.detail', ['locale' => 'id', 'slug' => 'panduan-bali']))
            ->assertOk()->assertSee('1 menit baca · 6 kali dibaca');
        $this->assertDatabaseHas('travel_guides', ['slug' => 'panduan-bali', 'read_count' => 6]);

        $this->get(route('travel_guides', ['locale' => 'id']))
            ->assertOk()->assertSee('1 menit baca · 6 kali dibaca');
    }

    public function test_travel_guide_tags_can_filter_the_public_listing(): void
    {
        $this->post(route('travel-guide.store'), [
            'title' => 'Panduan Pantai', 'slug' => 'panduan-pantai', 'lang' => 'id',
            'content' => '<p>Tips pantai di Bali.</p>', 'tags' => 'Bali, Pantai',
        ])->assertRedirect(route('pages.travel-guide'))->assertSessionHasNoErrors();
        $this->post(route('travel-guide.store'), [
            'title' => 'Panduan Gunung', 'slug' => 'panduan-gunung', 'lang' => 'id',
            'content' => '<p>Tips gunung di Bali.</p>', 'tags' => 'Bali, Alam',
        ])->assertRedirect(route('pages.travel-guide'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('travel_guides', [
            'slug' => 'panduan-pantai', 'tags' => '["Bali","Pantai"]',
        ]);
        $this->get(route('travel_guides', ['locale' => 'id', 'tag' => 'Pantai']))
            ->assertOk()->assertSee('Panduan Pantai')->assertDontSee('Panduan Gunung')
            ->assertSee('Pantai')->assertSee('Semua');
    }
}
