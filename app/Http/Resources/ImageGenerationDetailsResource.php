<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImageGenerationDetailsResource extends JsonResource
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
            'title' => $this->prompt,
            'status' => $this->status,
            'quality' => $this->quality,
            'size' => $this->size,
            'image_url' => $this->image_url,
            'is_active' => $this->is_active,
            'time' => $this->created_at,
            'actual_cost' => $this->actual_cost,
            'estimated_cost' => $this->estimated_cost,
            'cost' => $this->estimated_cost,
        ];
    }
}
