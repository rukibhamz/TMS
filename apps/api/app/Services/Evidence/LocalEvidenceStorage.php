<?php

namespace App\Services\Evidence;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;

class LocalEvidenceStorage implements EvidenceStorageInterface
{
    private const DISK = 'local';

    /**
     * @return array{disk: string, key: string, size: int, mime: string, sha256: string}
     */
    public function store(UploadedFile $file, string $pathPrefix): array
    {
        $contents = file_get_contents($file->getRealPath());
        $sha256 = hash('sha256', $contents !== false ? $contents : '');
        $safeName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $extension = $file->getClientOriginalExtension();
        $fileName = $safeName !== '' ? $safeName : 'upload';
        if ($extension !== '') {
            $fileName .= '.'.$extension;
        }

        $key = trim($pathPrefix, '/').'/'.Str::uuid().'_'.$fileName;

        Storage::disk(self::DISK)->put($key, $contents !== false ? $contents : '');

        return [
            'disk' => self::DISK,
            'key' => $key,
            'size' => (int) $file->getSize(),
            'mime' => $file->getMimeType() ?? 'application/octet-stream',
            'sha256' => $sha256,
        ];
    }

    public function temporaryUrl(string $disk, string $key, int $minutes, bool $inline = false): string
    {
        // Local driver does not implement temporaryUrl(); use a signed app route instead.
        if ($disk !== self::DISK) {
            throw new RuntimeException('LocalEvidenceStorage only serves the local disk.');
        }

        if (! Storage::disk(self::DISK)->exists($key)) {
            throw new RuntimeException('Evidence file not found.');
        }

        return URL::temporarySignedRoute(
            'evidence.local.download',
            now()->addMinutes(max(1, $minutes)),
            [
                'token' => encrypt([
                    'disk' => $disk,
                    'key' => $key,
                    'inline' => $inline,
                ]),
            ],
        );
    }

    public function delete(string $disk, string $key): void
    {
        Storage::disk($disk)->delete($key);
    }
}
