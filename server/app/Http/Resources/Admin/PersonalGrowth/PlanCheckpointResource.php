<?php

namespace App\Http\Resources\Admin\PersonalGrowth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanCheckpointResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date?->toDateString(),
            'title' => $this->title,
            'is_done' => $this->is_done,
            'done_at' => $this->done_at,
        ];
    }
}
