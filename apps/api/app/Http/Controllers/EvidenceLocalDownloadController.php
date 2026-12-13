<?php

namespace App\Http\Controllers;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class EvidenceLocalDownloadController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $payload = decrypt((string) $request->query('token'));

        if (! is_array($payload) || ! isset($payload['disk'], $payload['key'])) {
            throw new NotFoundHttpException('Invalid download token.');
        }

        $disk = (string) $payload['disk'];
        $key = (string) $payload['key'];
        $inline = (bool) ($payload['inline'] ?? false);

        /** @var FilesystemAdapter $filesystem */
        $filesystem = Storage::disk($disk);

        if ($disk !== 'local' || ! $filesystem->exists($key)) {
            throw new NotFoundHttpException('Evidence file not found.');
        }

        $fileName = basename($key);
        $mime = $filesystem->mimeType($key) ?: 'application/octet-stream';

        if ($inline) {
            return $filesystem->response($key, $fileName, [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="'.$fileName.'"',
            ]);
        }

        return $filesystem->download($key, $fileName);
    }
}
