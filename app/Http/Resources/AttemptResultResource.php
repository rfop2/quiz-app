<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttemptResultResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'attempt_id' => $this->resource['attempt']->id,
            'status' => $this->resource['attempt']->status,
            'total_correct' => $this->resource['total_correct'],
            'total_questions' => $this->resource['total_questions'],
            'score' => $this->resource['percentage'],
            'message' => $this->resource['message'],
            'questions' => $this->resource['questions'],
        ];
    }
}
