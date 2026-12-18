<?php

namespace App\Http\Resources\Admin\PersonalGrowth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanSectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'label' => $this->label,
            'notes' => $this->notes ?? '',
            'tasks' => PersonalGrowthTaskResource::collection($this->whenLoaded('tasks')),
            'checkpoints' => PlanCheckpointResource::collection($this->whenLoaded('checkpoints')),
        ];
    }
}
