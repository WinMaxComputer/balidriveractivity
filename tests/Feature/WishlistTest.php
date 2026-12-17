<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamp('email_verified_at')->nullable();
            $table->boolean('has_local_password')->default(true);
            $table->string('role')->nullable();
            $table->rememberToken();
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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('slug')->nullable();
            $table->string('product_name');
            $table->string('lang');
            $table->boolean('is_visible')->default(true);
            $table->text('product_foto')->nullable();
        });
        Schema::create('destinations', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('slug')->nullable();
            $table->string('name');
            $table->string('lang');
        });
        Schema::create('destination_fotos', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->text('foto')->nullable();
        });
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('guest_email');
        });
        Schema::create('tour_packages', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('tour_name');
        });
        Schema::create('tour_fotos', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->text('foto')->nullable();
        });
    }

    public function test_customer_can_save_and_remove_products_and_destinations_from_dashboard(): void
    {
        $user = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.test',
            'password' => Hash::make('secret123'),
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        DB::table('products')->insert([
            'code' => 'PRODUCT1', 'slug' => 'bali-tour', 'product_name' => 'Bali Tour',
            'lang' => 'en', 'is_visible' => true, 'product_foto' => ' ; product-first.webp;product-second.webp',
        ]);
        DB::table('destinations')->insert([
            'code' => 'DEST1', 'slug' => 'ubud', 'name' => 'Ubud', 'lang' => 'en',
        ]);
        DB::table('destination_fotos')->insert([
            'code' => 'DEST1', 'foto' => 'destination-first.webp;destination-second.webp',
        ]);
        $this->actingAs($user);

        $this->post(route('customer.wishlist.store'), ['type' => 'product', 'code' => 'PRODUCT1'])
            ->assertRedirect();
        $this->post(route('customer.wishlist.store'), ['type' => 'product', 'code' => 'PRODUCT1'])
            ->assertRedirect();
        $this->post(route('customer.wishlist.store'), ['type' => 'destination', 'code' => 'DEST1'])
            ->assertRedirect();
        $this->assertDatabaseCount('wishlist_items', 2);

        $this->get(route('customer.dashboard'))->assertOk()
            ->assertSee('My Wishlist')->assertSee('Bali Tour')->assertSee('Ubud')
            ->assertSee(mediaPhotoUrl('products', 'product-first.webp'))
            ->assertSee(mediaPhotoUrl('destinasi', 'destination-first.webp'))
            ->assertDontSee('product-second.webp')->assertDontSee('destination-second.webp')
            ->assertSee(route('mix_packages.detail', ['locale' => 'en', 'slug' => 'bali-tour']))
            ->assertSee(route('destinations.detail', ['locale' => 'en', 'slug' => 'ubud']));

        $this->delete(route('customer.wishlist.destroy', ['type' => 'product', 'code' => 'PRODUCT1']))
            ->assertRedirect();
        $this->get(route('customer.dashboard'))->assertOk()->assertDontSee('Bali Tour')->assertSee('Ubud');
        $this->assertDatabaseCount('wishlist_items', 1);
    }

    public function test_guest_is_prompted_to_sign_in_and_returns_to_the_item_page_after_login(): void
    {
        $this->view('includes.wishlist-button', [
            'itemType' => 'product',
            'itemCode' => 'PRODUCT1',
            'isSaved' => false,
            'isId' => false,
        ])->assertSee('Sign in to save')
            ->assertSee(route('customer.login', ['return_to' => '/']), false);

        $this->get(route('customer.login', ['return_to' => '/en/mix-detail/bali-tour']))->assertOk();
        $user = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.test',
            'password' => Hash::make('secret123'),
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->post(route('customer.login.submit'), [
            'email' => 'customer@example.test',
            'password' => 'secret123',
        ])->assertRedirect('/en/mix-detail/bali-tour');
    }

    public function test_wishlist_uses_a_placeholder_when_an_item_has_no_photo_or_was_removed(): void
    {
        $user = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.test',
            'password' => Hash::make('secret123'),
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        DB::table('destinations')->insert([
            'code' => 'DEST1', 'slug' => 'ubud', 'name' => 'Ubud', 'lang' => 'en',
        ]);
        DB::table('wishlist_items')->insert([
            ['user_id' => $user->id, 'item_type' => 'destination', 'item_code' => 'DEST1'],
            ['user_id' => $user->id, 'item_type' => 'product', 'item_code' => 'REMOVED'],
        ]);

        $response = $this->actingAs($user)->get(route('customer.dashboard'))->assertOk()
            ->assertSee('Ubud')->assertSee('REMOVED')->assertSee('Currently unavailable');
        $document = new \DOMDocument();
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $this->assertSame(2, $xpath->query('//div[contains(@class, "wishlist-thumbnail")]/i')->length);
    }

    public function test_hidden_products_cannot_be_added_to_a_wishlist(): void
    {
        $user = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.test',
            'password' => Hash::make('secret123'),
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        DB::table('products')->insert([
            'code' => 'HIDDEN1', 'slug' => 'hidden-tour', 'product_name' => 'Hidden Tour',
            'lang' => 'en', 'is_visible' => false,
        ]);

        $this->actingAs($user)->post(route('customer.wishlist.store'), [
            'type' => 'product',
            'code' => 'HIDDEN1',
        ])->assertNotFound();
        $this->assertDatabaseCount('wishlist_items', 0);
    }
}
