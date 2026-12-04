<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\MediaPhotos;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MediaPhotosTest extends TestCase
{
    private string $temporaryDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->temporaryDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'bda-media-test-'.Str::uuid();
        Storage::set('media-local', Storage::build([
            'driver' => 'local', 'root' => $this->temporaryDirectory.DIRECTORY_SEPARATOR.'source', 'throw' => true,
        ]));
        Storage::set('s3', Storage::build([
            'driver' => 'local', 'root' => $this->temporaryDirectory.DIRECTORY_SEPARATOR.'target',
            'url' => 'https://media.example.test', 'throw' => true,
        ]));
        Storage::set('public', Storage::build([
            'driver' => 'local', 'root' => $this->temporaryDirectory.DIRECTORY_SEPARATOR.'file-manager', 'throw' => true,
        ]));
        config(['filesystems.media_disk' => 's3']);

        $admin = new User();
        $admin->id = 1;
        $admin->role = 'admin';
        $this->actingAs($admin);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->temporaryDirectory);
        parent::tearDown();
    }

    public function test_all_gallery_uploads_use_the_selected_disk_and_urls(): void
    {
        foreach ([
            'destinasi.storeMedia' => 'destinasi',
            'activity.storeMedia' => 'activity',
            'products.storeMedia' => 'products',
            'travel-guide.storePhoto' => 'travel-guide',
        ] as $route => $directory) {
            $response = $this->post(route($route), ['file' => UploadedFile::fake()->image('photo.jpg')]);
            $response->assertOk();
            $name = $response->json('name');
            Storage::disk('s3')->assertExists($directory.'/'.$name);
            $this->assertSame("https://media.example.test/{$directory}/{$name}", mediaPhotoUrl($directory, $name));
        }
    }

    public function test_destination_delete_uses_the_selected_disk_and_protects_saved_photos(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('destination_fotos', function (Blueprint $table) {
            $table->string('code');
            $table->text('foto');
        });
        Storage::disk('s3')->put('destinasi/photo.webp', 'photo');
        DB::table('destination_fotos')->insert(['code' => 'DST1', 'foto' => 'photo.webp;']);
        $this->post(route('destinasi.deleteMedia'), ['filetodelete' => 'photo.webp'])->assertStatus(409);
        Storage::disk('s3')->assertExists('destinasi/photo.webp');
        DB::table('destination_fotos')->delete();
        $this->post(route('destinasi.deleteMedia'), ['filetodelete' => 'photo.webp'])->assertOk();
        Storage::disk('s3')->assertMissing('destinasi/photo.webp');
    }

    public function test_a_directory_is_not_treated_as_a_photo(): void
    {
        Storage::disk('s3')->makeDirectory('destinasi/not-a-photo.jpg');

        $this->assertFalse(MediaPhotos::exists('destinasi', 'not-a-photo.jpg'));
    }

    public function test_copy_verifies_files_and_refuses_to_overwrite_conflicts(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        foreach (['destination_fotos' => 'foto', 'activity_fotos' => 'foto', 'products' => 'product_foto', 'travel_guides' => 'photos'] as $table => $column) {
            Schema::create($table, function (Blueprint $blueprint) use ($column) {
                $blueprint->text($column)->nullable();
            });
        }
        $local = Storage::disk('media-local');
        $remote = Storage::disk('s3');
        foreach (['destinasi', 'activity', 'products', 'travel-guide'] as $directory) {
            $local->put($directory.'/photo.jpg', $directory);
        }
        Storage::disk('public')->put('photos/1/embedded.jpg', 'embedded');
        Storage::disk('public')->put('files/1/document.pdf', 'document');
        $this->artisan('images:copy-to-s3')->assertSuccessful();
        $this->artisan('images:copy-to-s3')->assertSuccessful();
        $this->assertSame('products', $remote->get('products/photo.jpg'));
        $this->assertSame('embedded', $remote->get('photos/1/embedded.jpg'));
        $this->assertSame('document', $remote->get('files/1/document.pdf'));
        $remote->put('products/photo.jpg', 'different');

        try {
            $this->artisan('images:copy-to-s3')->run();
            $this->fail('A conflicting remote object must stop the copy.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('S3 object differs', $exception->getMessage());
        }
        $this->assertSame('different', $remote->get('products/photo.jpg'));
        $this->assertSame('products', $local->get('products/photo.jpg'));
    }

    public function test_copy_stops_if_a_referenced_photo_is_missing(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('destination_fotos', function (Blueprint $table) {
            $table->text('foto');
        });
        DB::table('destination_fotos')->insert(['foto' => 'missing.jpg;']);

        try {
            $this->artisan('images:copy-to-s3')->run();
            $this->fail('A missing local photo must stop the copy.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('destinasi/missing.jpg', $exception->getMessage());
        }
        foreach (['activity_fotos' => 'foto', 'products' => 'product_foto', 'travel_guides' => 'photos'] as $table => $column) {
            Schema::create($table, function (Blueprint $blueprint) use ($column) {
                $blueprint->text($column)->nullable();
            });
        }
        Storage::disk('media-local')->put('destinasi/available.jpg', 'photo');
        $this->artisan('images:copy-to-s3', ['--allow-missing' => true])->assertExitCode(1);
        $this->assertSame('photo', Storage::disk('s3')->get('destinasi/available.jpg'));
    }

    public function test_travel_guide_public_and_admin_images_use_the_selected_url(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('travel_guides', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('title');
            $table->string('slug');
            $table->string('lang');
            $table->text('content');
            $table->integer('read_count')->default(0);
            $table->text('tags')->nullable();
            $table->text('photos')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->string('meta_keywords')->nullable();
            $table->timestamps();
        });
        DB::table('travel_guides')->insert([
            'code' => 'GUIDE1', 'title' => 'Bali', 'slug' => 'bali', 'lang' => 'en',
            'content' => '<img src="/storage/photos/1/embedded.jpg">', 'photos' => 'photo.webp;', 'created_at' => now(), 'updated_at' => now(),
        ]);
        Storage::disk('s3')->put('travel-guide/photo.webp', 'photo');
        $this->post(route('travel-guide.store'), [
            'id' => 1, 'code' => 'GUIDE1', 'title' => 'Bali', 'slug' => 'bali', 'lang' => 'en',
            'content' => '<img src="/storage/photos/1/embedded.jpg">', 'photos' => ['photo.webp'],
        ])->assertRedirect(route('pages.travel-guide'))->assertSessionHasNoErrors();
        $this->get(route('travel_guides.detail', ['locale' => 'en', 'slug' => 'bali']))
            ->assertOk()->assertSee('https://media.example.test/travel-guide/photo.webp', false)
            ->assertSee('https://media.example.test/photos/1/embedded.jpg', false);
        $this->get(route('travel-guide.edit', 1))
            ->assertOk()->assertSee(json_encode('https://media.example.test/travel-guide/'), false);
    }

    public function test_embedded_urls_only_rewrite_local_storage_links(): void
    {
        config(['app.url' => 'https://site.example.test']);
        $html = '<img src="/storage/photos/1/a.jpg"><img src="https://site.example.test/storage/photos/1/b.jpg">'
            .'<img src="https://other.example.test/storage/photos/1/c.jpg">';
        $this->assertSame(
            '<img src="https://media.example.test/photos/1/a.jpg"><img src="https://media.example.test/photos/1/b.jpg">'
            .'<img src="https://other.example.test/storage/photos/1/c.jpg">',
            MediaPhotos::contentUrls($html)
        );
    }

    public function test_file_manager_upload_returns_a_permanent_media_url(): void
    {
        config(['lfm.disk' => 's3']);
        $response = $this->post('/laravel-filemanager/upload?type=Images', [
            'upload' => UploadedFile::fake()->image('embedded.jpg', 10, 10),
        ]);
        $response->assertOk()->assertJsonPath('url', 'https://media.example.test/photos/1/embedded.jpg');
        Storage::disk('s3')->assertExists('photos/1/embedded.jpg');
        Storage::disk('s3')->assertExists('photos/1/thumbs/embedded.jpg');
        $this->get('/laravel-filemanager/resize?type=Images&img=embedded.jpg')->assertOk();
        $this->get('/laravel-filemanager/doresize?type=Images&img=embedded.jpg&dataWidth=8&dataHeight=8')->assertOk();
        $this->get('/laravel-filemanager/cropimage?type=Images&img=embedded.jpg&dataWidth=4&dataHeight=4&dataX=0&dataY=0')->assertOk();
        $this->assertSame([4, 4], array_slice(getimagesizefromstring(Storage::disk('s3')->get('photos/1/embedded.jpg')), 0, 2));
        $download = $this->get('/laravel-filemanager/download?type=Images&file=embedded.jpg');
        $download->assertOk();
        $this->assertSame(Storage::disk('s3')->get('photos/1/embedded.jpg'), $download->streamedContent());
    }

    public function test_s3_url_uses_the_configured_public_base(): void
    {
        Storage::forgetDisk('s3');
        config([
            'filesystems.disks.s3.key' => 'test',
            'filesystems.disks.s3.secret' => 'test',
            'filesystems.disks.s3.region' => 'us-east-1',
            'filesystems.disks.s3.bucket' => 'photos',
            'filesystems.disks.s3.url' => 'https://media.example.test/bucket',
            'filesystems.disks.s3.endpoint' => 'https://s3.example.test',
        ]);
        $this->assertSame('https://media.example.test/bucket/activity/example.jpg', MediaPhotos::url('activity', 'example.jpg'));
    }
}
