<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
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
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'notes' => $this->notes,
            'addresses' => ClientAddressResource::collection($this->whenLoaded('addresses')),
            'sketches_count' => $this->whenLoaded('sketches', function () {
                return $this->sketches->count();
            }),
            'estimates_count' => $this->whenLoaded('estimates', function () {
                return $this->estimates->count();
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

