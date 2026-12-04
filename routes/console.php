<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sitemap:generate', function () {
    \App\Support\PublicSitemap::generate()->writeToFile(public_path('sitemap.xml'));
    $this->info('Sitemap written to public/sitemap.xml.');
})->purpose('Generate the localized public sitemap');

Artisan::command('images:optimize', function () {
    $saved = 0;
    foreach (['products', 'activity', 'destinasi', 'rooms', 'travel-guide', 'tour'] as $dir) {
        $folder = public_path('assets/img/'.$dir);
        if (!is_dir($folder)) {
            continue;
        }
        foreach (new FilesystemIterator($folder, FilesystemIterator::SKIP_DOTS) as $file) {
            if (!$file->isFile() || !in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp'], true)) {
                continue;
            }
            $before = $file->getSize();
            \App\Support\ImageOptimizer::optimize($file->getPathname());
            clearstatcache(true, $file->getPathname());
            $saved += $before - filesize($file->getPathname());
        }
    }
    $this->info('Optimized uploaded images, saved '.round($saved / 1048576, 1).' MB.');
})->purpose('Downscale and recompress oversized uploaded images in place');

Artisan::command('images:copy-to-s3 {--allow-missing : Copy available files even if local database references are missing}', function () {
    $source = \Illuminate\Support\Facades\Storage::disk('media-local');
    $target = \Illuminate\Support\Facades\Storage::disk('s3');
    $missing = [];
    foreach ([
        ['destination_fotos', 'foto', 'destinasi'],
        ['activity_fotos', 'foto', 'activity'],
        ['products', 'product_foto', 'products'],
        ['travel_guides', 'photos', 'travel-guide'],
    ] as [$table, $column, $directory]) {
        foreach (\Illuminate\Support\Facades\DB::table($table)->select($column)->cursor() as $row) {
            foreach (array_filter(explode(';', $row->{$column} ?? ''), 'strlen') as $name) {
                if (str_contains($name, '/') || str_contains($name, '\\')) {
                    throw new \RuntimeException("Referenced local photo is invalid: {$directory}/{$name}.");
                }
                if (!$source->fileExists($directory.'/'.$name)) {
                    if (!$this->option('allow-missing')) {
                        throw new \RuntimeException("Referenced local photo is missing or invalid: {$directory}/{$name}.");
                    }
                    $missing[$directory.'/'.$name] = true;
                }
            }
        }
    }
    $hash = function ($disk, string $path): string {
        $stream = $disk->readStream($path);
        if ($stream === false) {
            throw new \RuntimeException("Unable to read {$path}.");
        }
        try {
            $context = hash_init('sha256');
            hash_update_stream($context, $stream);
            return hash_final($context);
        } finally {
            fclose($stream);
        }
    };
    $count = 0;
    foreach ([
        [$source, ['destinasi', 'activity', 'products', 'travel-guide']],
        [\Illuminate\Support\Facades\Storage::disk('public'), ['photos', 'files']],
    ] as [$source, $directories]) {
        foreach ($directories as $directory) {
            foreach ($source->allFiles($directory) as $path) {
                $sourceHash = $hash($source, $path);
                if ($target->fileExists($path)) {
                    if ($sourceHash !== $hash($target, $path)) {
                        throw new \RuntimeException("S3 object differs from local file: {$path}. No object was overwritten.");
                    }
                } else {
                    $stream = $source->readStream($path);
                    if ($stream === false) {
                        throw new \RuntimeException("Unable to read {$path}.");
                    }
                    try {
                        if (!$target->put($path, $stream)) {
                            throw new \RuntimeException("Unable to upload {$path}.");
                        }
                    } finally {
                        fclose($stream);
                    }
                    if ($sourceHash !== $hash($target, $path)) {
                        throw new \RuntimeException("Verification failed for {$path}. Inspect the S3 object before retrying.");
                    }
                }
                $count++;
                $this->line("Verified: {$path}");
            }
        }
    }
    $this->info("Verified {$count} files. Local files were not deleted.");
    if ($missing) {
        foreach (array_keys($missing) as $path) {
            $this->warn("Missing local photo: {$path}");
        }
        $this->error('Migration incomplete: '.count($missing).' referenced local photos are missing.');

        return 1;
    }
})->purpose('Copy and verify gallery and file manager media on S3');
