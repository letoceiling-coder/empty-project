<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EstimateItemResource extends JsonResource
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
            'estimate_id' => $this->estimate_id,
            'type_of_work' => new TypeOfWorkResource($this->whenLoaded('typeOfWork')),
            'material' => new MaterialResource($this->whenLoaded('material')),
            'kind' => new KindResource($this->whenLoaded('kind')),
            'unit' => new UnitResource($this->whenLoaded('unit')),
            'name' => $this->name,
            'quantity' => (float) $this->quantity,
            'price_client' => (float) $this->price_client,
            'price_dealer' => $this->price_dealer ? (float) $this->price_dealer : null,
            'price_montage' => $this->price_montage ? (float) $this->price_montage : null,
            'total_client' => (float) $this->total_client,
            'total_dealer' => $this->total_dealer ? (float) $this->total_dealer : null,
            'total_montage' => $this->total_montage ? (float) $this->total_montage : null,
            'order' => $this->order,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

