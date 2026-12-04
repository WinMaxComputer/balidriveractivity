<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaPhotos
{
    public static function url(string $directory, string $name): string
    {
        $path = $directory.'/'.$name;

        return config('filesystems.media_disk') === 'media-local'
            ? asset('assets/img/'.$path)
            : Storage::disk(config('filesystems.media_disk'))->url($path);
    }

    public static function contentUrls(?string $content): string
    {
        $content = $content ?? '';
        if (config('filesystems.media_disk') !== 's3') {
            return $content;
        }

        foreach (['photos', 'files'] as $directory) {
            $localPath = '/storage/'.$directory.'/';
            $remoteUrl = Storage::disk('s3')->url($directory.'/');
            $content = str_replace(rtrim(config('app.url'), '/').$localPath, $remoteUrl, $content);
            $content = preg_replace('~(?<![A-Za-z0-9:/._-])'.preg_quote($localPath, '~').'~', addcslashes($remoteUrl, '\\$'), $content);
        }

        return $content;
    }

    public static function exists(string $directory, string $name): bool
    {
        return Storage::disk(config('filesystems.media_disk'))->fileExists($directory.'/'.$name);
    }

    public static function upload(string $directory, UploadedFile $file): string
    {
        $name = Str::uuid().'.'.$file->extension();
        ImageOptimizer::optimize($file->getRealPath());
        $stream = fopen($file->getRealPath(), 'rb');
        if ($stream === false) {
            throw new \RuntimeException('Unable to read the uploaded photo.');
        }
        try {
            if (!Storage::disk(config('filesystems.media_disk'))->put($directory.'/'.$name, $stream)) {
                throw new \RuntimeException('Unable to store the uploaded photo.');
            }
        } finally {
            fclose($stream);
        }

        return $name;
    }

    public static function delete(string $directory, string $name): void
    {
        if (!Storage::disk(config('filesystems.media_disk'))->delete($directory.'/'.$name)) {
            throw new \RuntimeException('Unable to delete the photo.');
        }
    }
}
