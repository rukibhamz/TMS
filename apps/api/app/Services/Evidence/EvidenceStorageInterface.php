<?php

namespace App\Services\Evidence;

use Illuminate\Http\UploadedFile;

interface EvidenceStorageInterface
{
    /**
     * @return array{disk: string, key: string, size: int, mime: string, sha256: string}
     */
    public function store(UploadedFile $file, string $pathPrefix): array;

    public function temporaryUrl(string $disk, string $key, int $minutes, bool $inline = false): string;

    public function delete(string $disk, string $key): void;
}