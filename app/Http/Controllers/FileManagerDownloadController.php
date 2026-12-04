<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use UniSharp\LaravelFilemanager\Controllers\DownloadController;

class FileManagerDownloadController extends DownloadController
{
    public function getDownload()
    {
        if (config('lfm.disk') !== 's3') {
            return parent::getDownload();
        }

        $name = request('file');
        $file = $this->lfm->setName($name);
        $disk = Storage::disk('s3');
        $path = $file->path('storage');
        abort_unless($disk->fileExists($path), 404);
        $stream = $disk->readStream($path);
        if ($stream === false) {
            throw new \RuntimeException('Unable to read the file manager download.');
        }

        return response()->streamDownload(function () use ($stream) {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, $name, ['Content-Type' => $disk->mimeType($path)]);
    }
}
