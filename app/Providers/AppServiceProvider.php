<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(\UniSharp\LaravelFilemanager\Lfm::class, \App\Support\FileManagerLfm::class);
        $this->app->bind(\UniSharp\LaravelFilemanager\Controllers\DownloadController::class, \App\Http\Controllers\FileManagerDownloadController::class);
        $this->app->bind(\UniSharp\LaravelFilemanager\Controllers\CropController::class, \App\Http\Controllers\FileManagerCropController::class);
        $this->app->bind(\UniSharp\LaravelFilemanager\Controllers\ResizeController::class, \App\Http\Controllers\FileManagerResizeController::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        URL::defaults(['locale' => in_array(config('app.locale'), ['en', 'id'], true) ? config('app.locale') : 'en']);
        if (config('filesystems.media_disk') === 's3') {
            config(['lfm.disk' => 's3']);
        }
    }
}
