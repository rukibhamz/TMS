<?php

namespace App\Services\Evidence;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

class SharePointEvidenceStorage implements EvidenceStorageInterface
{
    public function __construct()
    {
        if (blank(config('services.sharepoint.site_id'))) {
            throw new InvalidArgumentException('SharePoint not configured');
        }
    }

    /**
     * @return array{disk: string, key: string, size: int, mime: string, sha256: string}
     */
    public function store(UploadedFile $file, string $pathPrefix): array
    {
        throw new InvalidArgumentException('SharePoint not configured');
    }

    public function temporaryUrl(string $disk, string $key, int $minutes, bool $inline = false): string
    {
        throw new InvalidArgumentException('SharePoint not configured');
    }

    public function delete(string $disk, string $key): void
    {
        throw new InvalidArgumentException('SharePoint not configured');
    }
}