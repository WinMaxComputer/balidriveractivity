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
