<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserStatisticsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'total_attempts' => $this->resource['total_attempts'],
            'completed_attempts' => $this->resource['completed_attempts'],
            'average_percentage_score' => $this->resource['average_percentage_score'],
            'completed_quizzes' => $this->resource['completed_quizzes'],
        ];
    }
}
