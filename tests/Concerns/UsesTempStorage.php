<?php

namespace Tests\Concerns;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

trait UsesTempStorage
{
    private string $tempStorageRoot;

    protected function setUpUsesTempStorage(): void
    {
        $this->tempStorageRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'si-career-test-'.uniqid('', true);
        mkdir($this->tempStorageRoot, 0777, true);

        config(['filesystems.disks.local.root' => $this->tempStorageRoot]);
        Storage::forgetDisk('local');
    }

    protected function tearDownUsesTempStorage(): void
    {
        Storage::forgetDisk('local');
        (new Filesystem)->deleteDirectory($this->tempStorageRoot);
    }
}
