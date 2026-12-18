<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;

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
        View::composer('pages.*', function (ViewContract $view) {
            $page = match (true) {
                Route::is('blog', 'blog.detail') => ['banner' => '1.webp', 'judul' => 'Blog'],
                Route::is('products', 'product.detail') => ['banner' => '1.webp', 'judul' => 'Our Products'],
                Route::is('about-us') => ['banner' => '2.webp', 'judul' => 'About Us'],
                Route::is('service') => ['banner' => '3.webp', 'judul' => 'Our Services'],
                Route::is('destinations', 'destinations.detail') => ['banner' => '1.webp', 'judul' => 'Bali Destinations'],
                Route::is('activities', 'activities.detail') => ['banner' => '5.webp', 'judul' => 'Bali Activities'],
                Route::is('travel_guides', 'travel_guides.detail') => ['banner' => '1.webp', 'judul' => __('Travel Guide & Tips')],
                Route::is('sitemap.page') => ['banner' => '1.webp', 'judul' => 'Sitemap'],
                Route::is('tour_packages', 'tour_packages.detail', 'tour_reviews.form', 'mix_packages', 'mix_packages.detail', 'product_reviews.form') => ['banner' => '1.webp', 'judul' => 'Mix Packages'],
                Route::is('events', 'transport') => ['banner' => '1.webp', 'judul' => Route::is('events') ? 'Events' : 'Transport'],
                Route::is('transfer', 'transfer.*') => ['banner' => '5.webp', 'judul' => 'Airport Transfer'],
                Route::is('checkout.*') => ['banner' => '1.webp', 'judul' => 'Checkout'],
                Route::is('customer.*', 'tracking.*') => ['banner' => '1.webp', 'judul' => 'Your Booking'],
                default => [],
            };

            $view->with(array_diff_key($page, $view->getData()));
        });
        if (config('filesystems.media_disk') === 's3') {
            config(['lfm.disk' => 's3']);
        }
    }
}
