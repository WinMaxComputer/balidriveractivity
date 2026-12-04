<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use UniSharp\LaravelFilemanager\LfmStorageRepository;

class FileManagerS3Storage extends LfmStorageRepository
{
    public function __construct(private string $objectPath, $helper)
    {
        parent::__construct($objectPath, $helper);
    }

    public function url($path)
    {
        return Storage::disk('s3')->url($path);
    }

    public function save($file)
    {
        $directory = dirname($this->objectPath);
        if (!Storage::disk('s3')->putFileAs($directory, $file, basename($this->objectPath))) {
            throw new \RuntimeException('Unable to store the file manager upload.');
        }
    }

    public function put($contents, $visibility = null)
    {
        if (!Storage::disk('s3')->put($this->objectPath, $contents)) {
            throw new \RuntimeException('Unable to store the file manager thumbnail.');
        }
    }

    public function makeDirectory()
    {
        if (!Storage::disk('s3')->makeDirectory($this->objectPath)) {
            throw new \RuntimeException('Unable to create the file manager directory.');
        }
    }
}
