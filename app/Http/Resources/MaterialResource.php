<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaterialResource extends JsonResource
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
            'user_id' => $this->user_id,
            'is_global' => $this->isGlobal(),
            'texture' => new TextureResource($this->whenLoaded('texture')),
            'manufacturer' => new ManufacturerResource($this->whenLoaded('manufacturer')),
            'color' => new ColorResource($this->whenLoaded('color')),
            'width' => $this->width,
            'name' => $this->name,
            'price' => (float) $this->price,
            'price_dealer' => $this->price_dealer ? (float) $this->price_dealer : null,
            'price_montage' => $this->price_montage ? (float) $this->price_montage : null,
            'active' => $this->active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

