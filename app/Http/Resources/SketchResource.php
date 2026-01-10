<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SketchResource extends JsonResource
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
            'client' => new ClientResource($this->whenLoaded('client')),
            'client_address' => new ClientAddressResource($this->whenLoaded('clientAddress')),
            'room' => new RoomResource($this->whenLoaded('room')),
            'texture' => new TextureResource($this->whenLoaded('texture')),
            'manufacturer' => new ManufacturerResource($this->whenLoaded('manufacturer')),
            'color' => new ColorResource($this->whenLoaded('color')),
            'material' => new MaterialResource($this->whenLoaded('material')),
            'title' => $this->title,
            'calc_id' => $this->calc_id,
            'status' => $this->status,
            'room_area' => (float) $this->room_area,
            'perimeter' => (float) $this->perimeter,
            'perimeter_shrink' => (float) $this->perimeter_shrink,
            'angles_count' => $this->angles_count,
            'width_final' => $this->width_final,
            'sq_polotna' => (float) $this->sq_polotna,
            'square_obrezkov' => (float) $this->square_obrezkov,
            'p_usadki_final' => (float) $this->p_usadki_final,
            'angle_final' => (float) $this->angle_final,
            'curvilinear_length' => (float) $this->curvilinear_length,
            'inner_cutout_length' => (float) $this->inner_cutout_length,
            'seam' => $this->seam,
            'seam_length' => $this->seam_length ? (float) $this->seam_length : null,
            'seam_length_shrunk' => $this->seam_length_shrunk ? (float) $this->seam_length_shrunk : null,
            'drawing_data' => $this->drawing_data,
            'polotna_data' => $this->polotna_data,
            'cuts_json' => $this->cuts_json,
            'lines_length' => $this->lines_length,
            'optimized_data' => $this->optimized_data,
            'notes' => $this->notes,
            'walls' => SketchWallResource::collection($this->whenLoaded('walls')),
            'diagonals' => SketchDiagonalResource::collection($this->whenLoaded('diagonals')),
            'vertices' => SketchVertexResource::collection($this->whenLoaded('vertices')),
            'inner_cutouts' => SketchInnerCutoutResource::collection($this->whenLoaded('innerCutouts')),
            'lighting' => SketchLightingResource::collection($this->whenLoaded('lighting')),
            'canvas' => SketchCanvasResource::collection($this->whenLoaded('canvas')),
            'seams' => SketchSeamResource::collection($this->whenLoaded('seams')),
            'images' => MediaResource::collection($this->whenLoaded('images')),
            'estimate' => new EstimateResource($this->whenLoaded('estimate')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

