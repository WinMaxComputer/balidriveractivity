<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminProductListingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_visible')->default(true);
            $table->string('code')->nullable();
            $table->string('product_name');
            $table->string('lang');
            $table->string('parent_type')->nullable();
            $table->integer('price')->default(0);
            $table->text('product_des')->nullable();
            $table->text('product_foto')->nullable();
        });
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('name');
            $table->string('lang');
        });
        $user = new User();
        $user->id = 1;
        $user->role = 'admin';
        $user->name = 'Admin';
        $this->actingAs($user);
    }

    public function test_pagination_keeps_all_languages_of_each_code_together(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            DB::table('products')->insert([
                'code' => sprintf('P%02d', $i), 'product_name' => 'English '.$i, 'lang' => 'en',
            ]);
        }
        DB::table('products')->insert(['code' => 'P10', 'product_name' => 'Indonesian 10', 'lang' => 'id']);

        $firstPage = $this->get(route('pages.products', 'all'))->assertOk()
            ->assertSeeInOrder(['Code: P10', 'English 10', 'Indonesian 10'])
            ->assertDontSee('English 11');
        $this->assertSame(11, $firstPage->viewData('pagination')->total());
        $this->get(route('pages.products', ['slug' => 'all', 'page' => 2]))->assertOk()
            ->assertSee('English 11')->assertDontSee('Indonesian 10');
        $filtered = $this->get(route('pages.products', ['slug' => 'cari', 'q' => 'English']))->assertOk();
        $nextPage = $filtered->viewData('pagination')->nextPageUrl();
        $this->assertStringContainsString('q=English', $nextPage);
        $this->get($nextPage)->assertOk()->assertSee('English 11')->assertDontSee('English 10');
    }

    public function test_search_by_name_or_code_shows_all_versions(): void
    {
        DB::table('products')->insert([
            ['code' => 'P1', 'product_name' => 'Waterfall', 'lang' => 'en'],
            ['code' => 'P1', 'product_name' => 'Air Terjun', 'lang' => 'id'],
            ['code' => 'P2', 'product_name' => 'Beach', 'lang' => 'en'],
        ]);
        $this->get(route('pages.products', ['slug' => 'cari', 'q' => 'Waterfall']))->assertOk()
            ->assertSeeInOrder(['Code: P1', 'Waterfall', 'Air Terjun'])->assertDontSee('Beach');
        $this->get(route('pages.products', ['slug' => 'cari', 'q' => 'P1']))->assertOk()
            ->assertSee('Waterfall')->assertSee('Air Terjun')->assertDontSee('Beach');
    }

    public function test_products_with_null_or_empty_codes_are_not_lost(): void
    {
        DB::table('products')->insert([
            ['code' => null, 'product_name' => 'Missing code', 'lang' => 'en'],
            ['code' => '', 'product_name' => 'Empty code', 'lang' => 'id'],
        ]);
        $response = $this->get(route('pages.products', 'all'))->assertOk()
            ->assertSee('Missing code')->assertSee('Empty code')->assertSee('No code');
        $this->assertSame(2, $response->viewData('pagination')->total());
    }

    public function test_product_list_shows_visibility_and_first_photo_with_a_fallback(): void
    {
        DB::table('products')->insert([
            ['code' => 'P1', 'product_name' => 'Visible tour', 'lang' => 'en', 'is_visible' => true, 'product_foto' => 'first.webp;second.webp'],
            ['code' => 'P2', 'product_name' => 'Hidden tour', 'lang' => 'en', 'is_visible' => false, 'product_foto' => null],
        ]);

        $response = $this->get(route('pages.products', 'all'))->assertOk()
            ->assertSee(mediaPhotoUrl('products', 'first.webp'))
            ->assertDontSee('second.webp')
            ->assertSee('Visible')->assertSee('Hidden')
            ->assertSee('Edit Visible tour (EN)');

        $document = new \DOMDocument();
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $this->assertSame(1, $xpath->query('//div[@class="products-thumbnail"]/img')->length);
        $this->assertSame(1, $xpath->query('//div[@class="products-thumbnail"]/i')->length);
    }
}
