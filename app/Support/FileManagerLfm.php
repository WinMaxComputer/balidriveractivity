<?php

namespace App\Support;

use UniSharp\LaravelFilemanager\Lfm;

class FileManagerLfm extends Lfm
{
    public function getStorage($storage_path)
    {
        if ($this->config('disk') === 's3') {
            return new FileManagerS3Storage($storage_path, $this);
        }

        return parent::getStorage($storage_path);
    }
}
