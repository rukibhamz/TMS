<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\KnowledgeDocument */
class KnowledgeDocumentResource extends JsonResource
{
    private bool $includeBody = false;

    public function includeBody(bool $include = true): self
    {
        $this->includeBody = $include;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'source_type' => $this->source_type,
            'body' => $this->when($this->includeBody, $this->body),
            'status' => $this->status,
            'chunk_count' => $this->chunk_count,
            'indexed_at' => $this->indexed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
