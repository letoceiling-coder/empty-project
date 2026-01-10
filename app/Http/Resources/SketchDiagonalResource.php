<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SketchDiagonalResource extends JsonResource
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
            'length' => (float) $this->length,
            'order' => $this->order,
            'fixed' => $this->fixed,
        ];
    }
}

