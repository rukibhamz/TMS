<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\AppraisalScore */
class AppraisalScoreResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'criterion_id' => $this->criterion_id,
            'score' => $this->score,
            'comment' => $this->comment,
        ];
    }
}