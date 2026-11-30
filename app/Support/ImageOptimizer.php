<?php

namespace App\Support;

class ImageOptimizer
{
    public static function optimize(string $path, int $maxWidth = 1920, int $quality = 82): void
    {
        if (!extension_loaded('gd') || !is_file($path)) {
            return;
        }

        $info = @getimagesize($path);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return;
        }

        [$width, $height, $type] = $info;
        $orientation = 1;
        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
        }
        if ($width <= $maxWidth && filesize($path) < 600 * 1024 && $orientation === 1) {
            return;
        }

        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            default => @imagecreatefromwebp($path),
        };
        if (!$image) {
            return;
        }

        $image = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        if (imagesx($image) > $maxWidth) {
            $image = imagescale($image, $maxWidth) ?: $image;
        }

        $temp = $path.'.tmp';
        $saved = match ($type) {
            IMAGETYPE_JPEG => imagejpeg($image, $temp, $quality),
            IMAGETYPE_PNG => imagealphablending($image, false) && imagesavealpha($image, true) && imagepng($image, $temp, 7),
            default => imagewebp($image, $temp, $quality),
        };
        imagedestroy($image);

        if ($saved && is_file($temp) && ($orientation !== 1 || filesize($temp) < filesize($path))) {
            rename($temp, $path);
        } else {
            @unlink($temp);
        }
    }
}
