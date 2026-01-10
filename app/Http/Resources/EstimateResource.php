<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EstimateResource extends JsonResource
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
            'user_id' => $this->user_id,
            'client' => new ClientResource($this->whenLoaded('client')),
            'sketch' => new SketchResource($this->whenLoaded('sketch')),
            'title' => $this->title,
            'description' => $this->description,
            'total_client' => (float) $this->total_client,
            'total_dealer' => $this->total_dealer ? (float) $this->total_dealer : null,
            'total_montage' => $this->total_montage ? (float) $this->total_montage : null,
            'status' => $this->status,
            'date' => $this->date?->format('Y-m-d'),
            'valid_until' => $this->valid_until?->format('Y-m-d'),
            'notes' => $this->notes,
            'items' => EstimateItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

