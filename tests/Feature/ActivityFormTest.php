<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class ActivityFormTest extends TestCase
{
    public function test_activity_photo_order_is_saved_and_restored_after_validation_errors(): void
    {
        $id = DB::table('activities')->insertGetId([
            'code' => 'ACT1', 'name' => 'Rafting', 'slug' => 'rafting', 'lang' => 'en',
            'type' => 'water', 'area' => '1;', 'deskripsi' => '',
        ]);
        DB::table('activity_fotos')->insert(['code' => 'ACT1', 'foto' => 'first.webp;second.webp;third.webp;']);
        $data = $this->data(['id' => $id, 'code' => 'ACT1', 'document' => ['third.webp', 'first.webp', 'second.webp']]);
        $this->post(route('activity.store'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_fotos', ['code' => 'ACT1', 'foto' => 'third.webp;first.webp;second.webp;']);

        $data['type'] = 'invalid';
        $data['document'] = ['second.webp', 'third.webp', 'first.webp'];
        $edit = route('activity.edit', $id);
        $this->from($edit)->post(route('activity.store'), $data)->assertSessionHasErrors('type');
        $this->get($edit)->assertOk()->assertSee('["second.webp","third.webp","first.webp"]', false)
            ->assertSeeInOrder(['black/js/admin-photo-order.js', 'setupAdminPhotoOrder']);
        $this->assertDatabaseHas('activity_fotos', ['code' => 'ACT1', 'foto' => 'third.webp;first.webp;second.webp;']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('travel_area', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('name');
            $table->string('slug');
            $table->string('lang');
            $table->string('type');
            $table->string('area');
            $table->text('deskripsi');
            $table->string('meta_title', 70)->nullable();
            $table->string('meta_keyword', 500)->nullable();
            $table->string('meta_description', 160)->nullable();
            $table->timestamps();
        });
        Schema::create('activity_fotos', function (Blueprint $table) {
            $table->string('code')->unique();
            $table->text('foto');
            $table->timestamps();
        });
        DB::table('travel_area')->insert([
            ['id' => 1, 'name' => 'ubud'],
            ['id' => 5, 'name' => 'kintamani'],
        ]);
        $user = new User();
        $user->id = 1;
        $user->role = 'admin';
        $user->name = 'Admin';
        $this->actingAs($user);
    }

    private function data(array $overrides = []): array
    {
        return array_merge([
            'code' => '', 'name' => 'Rafting', 'slug' => 'rafting',
            'lang' => 'en', 'type' => 'water', 'area' => ['1', '5'],
            'deskripsi' => 'A river activity.', 'documents_present' => '1',
            'document' => ['photo.webp'],
        ], $overrides);
    }

    public function test_admin_activity_list_groups_translations_and_filters_codes(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            DB::table('activities')->insert([
                'code' => sprintf('ACT%02d', $i), 'name' => 'Rafting '.$i, 'slug' => 'rafting-'.$i,
                'lang' => 'en', 'type' => 'water', 'area' => '1;', 'deskripsi' => 'River',
            ]);
        }
        DB::table('activities')->insert([
            'code' => 'ACT10', 'name' => 'Arung 10', 'slug' => 'arung-10',
            'lang' => 'id', 'type' => 'water', 'area' => '1;', 'deskripsi' => 'Sungai',
        ]);
        DB::table('activity_fotos')->insert(['code' => 'ACT10', 'foto' => 'first.webp;second.webp']);

        $response = $this->get(route('pages.activity', 'all'))->assertOk()
            ->assertSeeInOrder(['Code: ACT10', 'Rafting 10', 'Arung 10'])
            ->assertSee(mediaPhotoUrl('activity', 'first.webp'))->assertDontSee('second.webp')
            ->assertDontSee('Rafting 11');
        $this->assertSame(11, $response->viewData('pagination')->total());
        $this->get(route('pages.activity', ['slug' => 'all', 'page' => 2]))->assertOk()->assertSee('Rafting 11');
        $this->get(route('pages.activity', ['slug' => 'all', 'q' => 'Arung']))->assertOk()
            ->assertSee('Rafting 10')->assertSee('Arung 10')->assertDontSee('Rafting 11');
        $this->get(route('pages.activity', ['slug' => 'all', 'q' => 'Arung', 'lang' => 'id']))->assertOk()
            ->assertSee('Arung 10')->assertDontSee('Rafting 10');
    }

    public function test_create_form_shows_supported_selects_and_saves_multiple_areas(): void
    {
        $this->get(route('pages.activity_add'))->assertOk()
            ->assertSee('name="area[]"', false)->assertSee('Land Activity')
            ->assertSee('Water Activity')->assertSee('English')->assertSee('Kintamani')
            ->assertSee('Generate a new code automatically')->assertSee('SEO settings');
        $this->post(route('activity.store'), $this->data([
            'meta_title' => 'Bali Rafting Guide',
            'meta_keyword' => 'Bali rafting, river adventure',
            'meta_description' => 'Discover rafting adventures in Bali.',
        ]))
            ->assertRedirect(route('pages.activity', 'all'))->assertSessionHasNoErrors();
        $code = DB::table('activities')->value('code');
        $this->assertMatchesRegularExpression('/^ACT-[A-Z0-9]{16}$/', $code);
        $this->assertDatabaseHas('activities', ['code' => $code, 'lang' => 'en', 'type' => 'water', 'area' => '1;5;']);
        $this->assertDatabaseHas('activities', [
            'code' => $code,
            'meta_title' => 'Bali Rafting Guide',
            'meta_description' => 'Discover rafting adventures in Bali.',
        ]);
        $this->assertDatabaseHas('activity_fotos', ['code' => $code, 'foto' => 'photo.webp;']);
    }

    public function test_edit_keeps_selected_values_and_can_edit_an_activity_without_a_photo_row(): void
    {
        $id = DB::table('activities')->insertGetId([
            'code' => 'ACT1', 'name' => 'Rafting', 'slug' => 'rafting', 'lang' => 'id',
            'type' => 'water', 'area' => '1;5;', 'deskripsi' => '',
        ]);
        $this->get(route('activity.edit', $id))->assertOk()
            ->assertSee('value="id" selected', false)
            ->assertSee('value="water" selected', false)
            ->assertSee('value="1" checked', false)
            ->assertSee('value="5" checked', false);
        $this->post(route('activity.store'), $this->data(['id' => $id, 'code' => 'ACT1', 'lang' => 'id', 'area' => ['5'], 'document' => []]))
            ->assertRedirect(route('pages.activity', 'all'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activities', ['id' => $id, 'area' => '5;', 'lang' => 'id']);
    }

    public function test_new_translation_without_uploads_keeps_the_shared_gallery(): void
    {
        DB::table('activities')->insert([
            'code' => 'ACT1', 'name' => 'Rafting', 'slug' => 'rafting', 'lang' => 'en',
            'type' => 'water', 'area' => '1;', 'deskripsi' => '',
        ]);
        DB::table('activity_fotos')->insert(['code' => 'ACT1', 'foto' => 'original.webp;']);
        $this->get(route('pages.activity_add'))->assertOk()->assertSee('Rafting — ACT1 (en)');
        $this->post(route('activity.store'), $this->data(['code' => 'ACT1', 'lang' => 'id', 'document' => []]))
            ->assertRedirect(route('pages.activity', 'all'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_fotos', ['code' => 'ACT1', 'foto' => 'original.webp;']);
        $this->assertDatabaseHas('activities', ['code' => 'ACT1', 'lang' => 'id']);
    }

    public function test_existing_code_rejects_duplicate_language_and_unknown_codes(): void
    {
        DB::table('activities')->insert([
            'code' => 'ACT1', 'name' => 'Rafting', 'slug' => 'rafting', 'lang' => 'en',
            'type' => 'water', 'area' => '1;', 'deskripsi' => '',
        ]);
        $this->from(route('pages.activity_add'))->post(route('activity.store'), $this->data(['code' => 'ACT1']))
            ->assertSessionHasErrors('code');
        $this->from(route('pages.activity_add'))->post(route('activity.store'), $this->data(['code' => 'UNKNOWN']))
            ->assertSessionHasErrors('code');
        $this->assertDatabaseCount('activities', 1);
    }

    public function test_generated_code_retries_an_existing_photo_code(): void
    {
        DB::table('activity_fotos')->insert(['code' => 'ACT-XXXXXXXXXXXXXXXX', 'foto' => 'old.webp;']);
        $generated = 0;
        Str::createRandomStringsUsing(function () use (&$generated) {
            return ++$generated === 1 ? str_repeat('X', 16) : str_repeat('Y', 16);
        });
        try {
            $this->post(route('activity.store'), $this->data())
                ->assertRedirect(route('pages.activity', 'all'))->assertSessionHasNoErrors();
        } finally {
            Str::createRandomStringsNormally();
        }
        $this->assertDatabaseHas('activities', ['code' => 'ACT-YYYYYYYYYYYYYYYY']);
        $this->assertDatabaseHas('activity_fotos', ['code' => 'ACT-XXXXXXXXXXXXXXXX', 'foto' => 'old.webp;']);
    }

    public function test_failed_code_generation_shows_an_error_without_saving(): void
    {
        DB::table('activity_fotos')->insert(['code' => 'ACT-XXXXXXXXXXXXXXXX', 'foto' => 'old.webp;']);
        Str::createRandomStringsUsing(fn () => str_repeat('X', 16));
        try {
            $this->from(route('pages.activity_add'))->post(route('activity.store'), $this->data())
                ->assertRedirect(route('pages.activity_add'))->assertSessionHasErrors('code');
        } finally {
            Str::createRandomStringsNormally();
        }
        $this->assertDatabaseCount('activities', 0);
        $this->assertDatabaseHas('activity_fotos', ['code' => 'ACT-XXXXXXXXXXXXXXXX', 'foto' => 'old.webp;']);
    }

    public function test_invalid_options_show_errors_and_keep_entered_values_and_uploaded_photos(): void
    {
        $this->from(route('pages.activity_add'))->post(route('activity.store'), $this->data([
            'type' => 'invalid', 'area' => ['999'], 'lang' => 'fr',
        ]))->assertRedirect(route('pages.activity_add'))->assertSessionHasErrors(['type', 'area.0', 'lang']);
        $this->get(route('pages.activity_add'))->assertOk()
            ->assertSee('Rafting')->assertSee('photo.webp')->assertSee('The selected type is invalid.');
        $this->assertDatabaseCount('activities', 0);
    }

    public function test_existing_legacy_values_remain_editable(): void
    {
        $id = DB::table('activities')->insertGetId([
            'code' => 'ACT1', 'name' => 'Rafting', 'slug' => 'rafting', 'lang' => 'legacy',
            'type' => 'other', 'area' => '99;', 'deskripsi' => '',
        ]);
        $this->get(route('activity.edit', $id))->assertOk()
            ->assertSee('other (existing)')->assertSee('99 (existing)')->assertSee('legacy (existing)');
        $this->post(route('activity.store'), $this->data([
            'id' => $id, 'code' => 'ACT1', 'lang' => 'legacy', 'type' => 'other', 'area' => ['99'],
        ]))->assertRedirect(route('pages.activity', 'all'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activities', ['id' => $id, 'lang' => 'legacy', 'type' => 'other', 'area' => '99;']);
    }

    public function test_activity_detail_preserves_content_and_allows_browsing_all_photos(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_visible')->default(true);
            $table->string('code');
            $table->string('product_name');
            $table->string('slug');
            $table->string('lang');
            $table->text('product_foto');
            $table->text('dst_type')->nullable();
            $table->text('parent_type')->nullable();
            $table->text('itinerary')->nullable();
            $table->decimal('price');
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->unsignedTinyInteger('discount_percent_2_3')->default(0);
            $table->unsignedTinyInteger('discount_percent_4_plus')->default(0);
            $table->json('price_tiers')->nullable();
            $table->string('tour_duration')->nullable();
            $table->string('recommendation_badge')->nullable();
        });
        Schema::create('review_ratings', function (Blueprint $table) {
            $table->id();
            $table->string('product_code');
            $table->integer('star_rating');
            $table->string('status');
        });
        Schema::create('destinations', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('type');
        });
        Schema::create('countries', function (Blueprint $table) {
            $table->string('country_code');
            $table->string('country_name');
        });
        DB::table('activities')->insert([
            ['code' => 'ACT1', 'name' => 'Rafting', 'slug' => 'rafting', 'lang' => 'en',
                'type' => 'water', 'area' => '1;', 'deskripsi' => '<p>First paragraph.</p><ul><li>Second section</li></ul>'],
            ['code' => 'ACT2', 'name' => 'Cycling', 'slug' => 'cycling', 'lang' => 'en',
                'type' => 'land', 'area' => '1;', 'deskripsi' => '<p>Cycle.</p>'],
            ['code' => 'ACT3', 'name' => 'Diving', 'slug' => 'diving', 'lang' => 'en',
                'type' => 'water', 'area' => '5;', 'deskripsi' => '<p>Dive.</p>'],
        ]);
        DB::table('activity_fotos')->insert([
            'code' => 'ACT1', 'foto' => '1.webp;2.webp;3.webp;4.webp;5.webp;6.webp;',
        ]);
        $itinerary = json_encode(['format' => 'product_itinerary_v1', 'items' => [
            ['reference' => 'activity:1', 'note' => '', 'legacy_html' => false],
        ]]);
        foreach ([
            ['River trip', 'ACT1;', $itinerary],
            ['Bike trip', 'ACT2;', null],
            ['Sea trip', 'ACT3;', null],
        ] as $index => [$name, $activities, $items]) {
            DB::table('products')->insert([
                'code' => 'PROD'.($index + 1), 'product_name' => $name, 'slug' => 'p'.($index + 1), 'lang' => 'en',
                'parent_type' => $activities, 'itinerary' => $items, 'product_foto' => 'trip.webp;', 'price' => 25,
            ]);
        }

        $response = $this->get(route('activities.detail', ['locale' => 'en', 'slug' => 'rafting']));
        $response->assertOk()
            ->assertSee('<p>First paragraph.</p><ul><li>Second section</li></ul>', false)
            ->assertSee('+1 Photos')
            ->assertSee('6.webp')
            ->assertSee('Featured in these tours')->assertSee('River trip')
            ->assertSee('More Tours in')->assertSee('This Area')->assertSee('Bike trip')
            ->assertDontSee('Sea trip');
        $this->assertSame(1, substr_count($response->getContent(), 'class="tour-card"'));

        DB::table('products')->delete();
        $this->get(route('activities.detail', ['locale' => 'en', 'slug' => 'rafting']))
            ->assertOk()->assertDontSee('Featured in these tours')->assertDontSee('More Tours in');
    }
}
