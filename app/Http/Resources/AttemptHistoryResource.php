<?php

namespace App\Http\Resources;

use App\Models\Attempt;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttemptHistoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'quiz' => [
                'id' => $this->quiz->id,
                'title' => $this->quiz->title,
            ],
            'status' => $this->status,
            'score' => $this->status === Attempt::STATUS_FINISHED
                ? (float) $this->score
                : null,
            'notification_status' => $this->notification_status,
            'notification_error' => $this->notification_error,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
