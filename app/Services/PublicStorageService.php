<?php

namespace App\Services;

class PublicStorageService
{
    public function persistentPublicDiskAvailable(): bool
    {
        $disk = config('filesystems.disks.public');

        return ! app()->environment('production') || (
            ($disk['driver'] ?? null) === 's3'
            && filled($disk['bucket'] ?? null)
            && filled($disk['url'] ?? null)
            && filled($disk['endpoint'] ?? null)
            && filled($disk['key'] ?? null)
            && filled($disk['secret'] ?? null)
            && filled($disk['region'] ?? null)
        );
    }
}
