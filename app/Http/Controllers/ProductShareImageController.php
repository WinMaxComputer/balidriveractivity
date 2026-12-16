<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductShareImageController extends Controller
{
    public function __invoke(int $id, string $version)
    {
        $product = DB::table('products')->where('id', $id)->first(['product_foto']);
        abort_unless($product, 404);
        $photos = array_values(array_filter(array_map('trim', explode(';', $product->product_foto ?? '')), 'strlen'));
        $photo = $photos[0] ?? null;
        abort_unless($photo && hash_equals(substr(hash('sha256', $photo), 0, 16), $version), 404);

        $stream = Storage::disk(config('filesystems.media_disk'))->readStream('products/'.$photo);
        if (!is_resource($stream)) {
            throw new \RuntimeException('Unable to read the product share image.');
        }
        try {
            $contents = stream_get_contents($stream, 10 * 1024 * 1024 + 1);
        } finally {
            fclose($stream);
        }
        if ($contents === false || strlen($contents) > 10 * 1024 * 1024) {
            throw new \RuntimeException('The product share image could not be read or exceeds 10 MB.');
        }

        $info = @getimagesizefromstring($contents);
        if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 40000000) {
            throw new \RuntimeException('The product share image is invalid or exceeds 40 megapixels.');
        }
        $source = @imagecreatefromstring($contents);
        if (!$source) {
            throw new \RuntimeException('The product share image format is not supported by GD.');
        }
        $canvas = imagecreatetruecolor(1200, 630);
        if (!$canvas) {
            throw new \RuntimeException('Unable to create the product share image.');
        }

        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        $cropWidth = min($info[0], (int) round($info[1] * 1200 / 630));
        $cropHeight = min($info[1], (int) round($info[0] * 630 / 1200));
        imagecopyresampled($canvas, $source, 0, 0, (int) (($info[0] - $cropWidth) / 2), (int) (($info[1] - $cropHeight) / 2), 1200, 630, $cropWidth, $cropHeight);
        imagedestroy($source);

        $output = fopen('php://temp', 'w+b');
        if ($output === false) {
            throw new \RuntimeException('Unable to create the product share image buffer.');
        }
        try {
            for ($quality = 82; $quality >= 12; $quality -= 10) {
                ftruncate($output, 0);
                rewind($output);
                if (!imagejpeg($canvas, $output, $quality)) {
                    throw new \RuntimeException('Unable to encode the product share image.');
                }
                rewind($output);
                $jpeg = stream_get_contents($output);
                if ($jpeg !== false && strlen($jpeg) <= 256 * 1024) {
                    return response($jpeg, 200, [
                        'Content-Type' => 'image/jpeg',
                        'Cache-Control' => 'public, max-age=86400',
                    ]);
                }
            }
        } finally {
            fclose($output);
            imagedestroy($canvas);
        }

        throw new \RuntimeException('The product share image exceeds the preview size limit.');
    }
}
