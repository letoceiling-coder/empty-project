<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SketchInnerCutoutResource extends JsonResource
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
            'sketch_id' => $this->sketch_id,
            'geometry_data' => $this->geometry_data,
            'type' => $this->type,
            'length' => (float) $this->length,
            'area' => (float) $this->area,
            'order' => $this->order,
        ];
    }
}

