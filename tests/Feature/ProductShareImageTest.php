<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class ProductShareImageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'filesystems.media_disk' => 's3']);
        DB::purge('sqlite');
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_visible')->default(true);
            $table->text('product_foto')->nullable();
        });
        DB::table('products')->insert(['id' => 1, 'product_foto' => ' ; photo.webp ; second.jpg']);
    }

    public function test_webp_photo_is_served_as_a_sized_jpeg_for_social_previews(): void
    {
        $image = imagecreatetruecolor(400, 300);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 0, 0));
        ob_start();
        imagewebp($image);
        $webp = ob_get_clean();
        imagedestroy($image);
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, $webp);
        rewind($stream);
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('readStream')->once()->with('products/photo.webp')->andReturn($stream);
        Storage::shouldReceive('disk')->once()->with('s3')->andReturn($disk);

        $response = $this->get(route('product.share-image', ['id' => 1, 'version' => substr(hash('sha256', 'photo.webp'), 0, 16)]))
            ->assertOk()->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('Cache-Control', 'max-age=86400, public');
        $contents = $response->getContent();
        $info = getimagesizefromstring($contents);
        $this->assertSame(IMAGETYPE_JPEG, $info[2]);
        $this->assertSame([1200, 630], [$info[0], $info[1]]);
        $this->assertLessThanOrEqual(256 * 1024, strlen($contents));
    }

    public function test_stale_or_missing_photo_urls_are_rejected(): void
    {
        $version = substr(hash('sha256', 'photo.webp'), 0, 16);
        $this->get(route('product.share-image', ['id' => 1, 'version' => str_repeat('0', 16)]))->assertNotFound();
        $this->get(route('product.share-image', ['id' => 2, 'version' => $version]))->assertNotFound();
        DB::table('products')->where('id', 1)->update(['product_foto' => 'new.webp']);
        $this->get(route('product.share-image', ['id' => 1, 'version' => $version]))->assertNotFound();
    }

    public function test_detailed_photos_are_compressed_within_the_preview_size_limit(): void
    {
        $image = imagecreatetruecolor(1200, 630);
        for ($y = 0; $y < 630; $y++) {
            for ($x = 0; $x < 1200; $x++) {
                imagesetpixel($image, $x, $y, mt_rand(0, 0xffffff));
            }
        }
        $stream = fopen('php://temp', 'w+b');
        imagepng($image, $stream);
        rewind($stream);
        imagedestroy($image);
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('readStream')->once()->with('products/photo.webp')->andReturn($stream);
        Storage::shouldReceive('disk')->once()->with('s3')->andReturn($disk);

        $response = $this->get(route('product.share-image', ['id' => 1, 'version' => substr(hash('sha256', 'photo.webp'), 0, 16)]))->assertOk();
        $this->assertLessThanOrEqual(256 * 1024, strlen($response->getContent()));
    }

    public function test_invalid_image_is_reported_instead_of_returning_a_broken_preview(): void
    {
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, 'not an image');
        rewind($stream);
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('readStream')->once()->with('products/photo.webp')->andReturn($stream);
        Storage::shouldReceive('disk')->once()->with('s3')->andReturn($disk);

        $this->withoutExceptionHandling();
        $this->expectException(\RuntimeException::class);
        $this->get(route('product.share-image', ['id' => 1, 'version' => substr(hash('sha256', 'photo.webp'), 0, 16)]));
    }
}
