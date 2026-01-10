<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TypeOfWorkResource extends JsonResource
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
            'name' => $this->name,
            'group' => new GroupResource($this->whenLoaded('group')),
            'kind' => new KindResource($this->whenLoaded('kind')),
            'unit' => new UnitResource($this->whenLoaded('unit')),
            'price' => (float) $this->price,
            'price_dealer' => $this->price_dealer ? (float) $this->price_dealer : null,
            'price_montage' => $this->price_montage ? (float) $this->price_montage : null,
            'description' => $this->description,
            'order' => $this->order,
            'active' => $this->active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

