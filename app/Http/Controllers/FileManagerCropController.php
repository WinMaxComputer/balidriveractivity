<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use UniSharp\LaravelFilemanager\Controllers\CropController;
use UniSharp\LaravelFilemanager\Events\ImageIsCropping;
use UniSharp\LaravelFilemanager\Events\ImageWasCropped;
use UniSharp\LaravelFilemanager\Services\ImageService;

class FileManagerCropController extends CropController
{
    public function __construct(private ImageService $images)
    {
        parent::__construct($images);
    }

    public function getCropImage($overWrite = true)
    {
        if (config('lfm.disk') !== 's3') {
            return parent::getCropImage($overWrite);
        }

        $name = request('img');
        $file = $this->lfm->setName($name);
        $path = $file->path('storage');
        $image = $this->images->read($file->get());
        event(new ImageIsCropping($path));
        if (!$overWrite) {
            $extension = pathinfo($name, PATHINFO_EXTENSION);
            $name = pathinfo($name, PATHINFO_FILENAME).'_cropped_'.time().'.'.$extension;
        }
        $crop = request()->only('dataWidth', 'dataHeight', 'dataX', 'dataY');
        $output = $this->lfm->setName($name)->path('storage');
        if (!Storage::disk('s3')->put($output, (string) $image->crop(...array_values($crop))->encodeByMediaType())) {
            throw new \RuntimeException('Unable to store the cropped image.');
        }
        $this->lfm->setName(null)->generateThumbnail($name);
        event(new ImageWasCropped($path));
    }
}
