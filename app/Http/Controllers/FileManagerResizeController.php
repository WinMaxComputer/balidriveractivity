<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use UniSharp\LaravelFilemanager\Controllers\ResizeController;
use UniSharp\LaravelFilemanager\Events\ImageIsResizing;
use UniSharp\LaravelFilemanager\Events\ImageWasResized;
use UniSharp\LaravelFilemanager\Services\ImageService;

class FileManagerResizeController extends ResizeController
{
    public function __construct(private ImageService $images)
    {
        parent::__construct($images);
    }

    public function getResize()
    {
        if (config('lfm.disk') !== 's3') {
            return parent::getResize();
        }

        $image = request('img');
        $original = $this->images->read($this->lfm->setName($image)->get());
        $originalWidth = $original->width();
        $originalHeight = $original->height();
        $ratio = min(1, 600 / $originalWidth, 400 / $originalHeight);

        return view('laravel-filemanager::resize')
            ->with('img', $this->lfm->pretty($image))
            ->with('height', number_format($originalHeight * $ratio, 0))
            ->with('width', $originalWidth * $ratio)
            ->with('original_height', $originalHeight)
            ->with('original_width', $originalWidth)
            ->with('scaled', $ratio < 1)
            ->with('ratio', $ratio);
    }

    public function performResize($overWrite = true)
    {
        if (config('lfm.disk') !== 's3') {
            return parent::performResize($overWrite);
        }

        $name = request('img');
        $file = $this->lfm->setName($name);
        $path = $file->path('storage');
        $image = $this->images->read($file->get());
        event(new ImageIsResizing($path));
        if (!$overWrite) {
            $extension = pathinfo($name, PATHINFO_EXTENSION);
            $name = pathinfo($name, PATHINFO_FILENAME).'_resized_'.time().'.'.$extension;
        }
        $output = $this->lfm->setName($name)->path('storage');
        if (!Storage::disk('s3')->put($output, (string) $image->resize(request('dataWidth'), request('dataHeight'))->encodeByMediaType())) {
            throw new \RuntimeException('Unable to store the resized image.');
        }
        $this->lfm->setName(null)->generateThumbnail($name);
        event(new ImageWasResized($path));

        return 'OK';
    }
}
