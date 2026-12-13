<?php

namespace App\Services\Evidence;

use App\Models\Evidence;
use App\Models\FinanceRequest;
use App\Models\Goal;
use App\Models\ScheduleItem;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class EvidenceService
{
    /** @var array<string, class-string<Model>> */
    public const ATTACHABLE_TYPES = [
        'task' => Task::class,
        'schedule_item' => ScheduleItem::class,
        'goal' => Goal::class,
        'finance_request' => FinanceRequest::class,
    ];

    public function __construct(private readonly EvidenceStorageInterface $storage) {}

    public function resolveAttachable(string $type, int $id): Model
    {
        $class = self::ATTACHABLE_TYPES[$type] ?? null;

        if ($class === null) {
            throw new InvalidArgumentException('Invalid attachable type.');
        }

        return $class::query()->findOrFail($id);
    }

    public function create(
        UploadedFile $file,
        User $uploader,
        Model $attachable,
        ?string $note = null,
    ): Evidence {
        $maxBytes = (int) config('evidence.max_bytes');
        if ($file->getSize() > $maxBytes) {
            throw new InvalidArgumentException('File exceeds maximum allowed size.');
        }

        $pathPrefix = sprintf(
            'evidence/%s/%d',
            str_replace('\\', '_', $attachable->getMorphClass()),
            (int) $attachable->getKey(),
        );

        $stored = $this->storage->store($file, $pathPrefix);

        return Evidence::query()->create([
            'attachable_type' => $attachable->getMorphClass(),
            'attachable_id' => $attachable->getKey(),
            'uploaded_by' => $uploader->id,
            'file_name' => $file->getClientOriginalName(),
            'storage_disk' => $stored['disk'],
            'storage_key' => $stored['key'],
            'mime_type' => $stored['mime'],
            'size_bytes' => $stored['size'],
            'sha256' => $stored['sha256'],
            'note' => $note,
            'status' => Evidence::STATUS_PENDING,
        ]);
    }

    public function verify(Evidence $evidence, User $verifier): Evidence
    {
        $evidence->update([
            'status' => Evidence::STATUS_VERIFIED,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
            'return_reason' => null,
        ]);

        return $evidence->fresh();
    }

    public function return(Evidence $evidence, User $verifier, string $reason): Evidence
    {
        $evidence->update([
            'status' => Evidence::STATUS_RETURNED,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
            'return_reason' => $reason,
        ]);

        return $evidence->fresh();
    }

    public function temporaryDownloadUrl(
        Evidence $evidence,
        User $user,
        int $minutes = 15,
        bool $inline = false,
    ): string {
        if (! Gate::forUser($user)->allows('download', $evidence)) {
            throw new AccessDeniedHttpException('Not authorized to download this evidence.');
        }

        return $this->storage->temporaryUrl(
            $evidence->storage_disk,
            $evidence->storage_key,
            $minutes,
            $inline,
        );
    }
}