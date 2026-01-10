<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sketch extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = [
        'user_id', 'client_id', 'client_address_id', 'room_id',
        'texture_id', 'manufacturer_id', 'color_id', 'material_id',
        'title', 'calc_id', 'status',
        'room_area', 'perimeter', 'perimeter_shrink', 'angles_count',
        'width_final',
        'sq_polotna', 'square_obrezkov', 'p_usadki_final', 'angle_final',
        'curvilinear_length', 'inner_cutout_length', 'seam', 'seam_length', 'seam_length_shrunk',
        'drawing_data', 'polotna_data', 'cuts_json', 'lines_length', 'optimized_data',
        'notes'
    ];
    
    protected $casts = [
        'room_area' => 'decimal:2',
        'perimeter' => 'decimal:2',
        'perimeter_shrink' => 'decimal:2',
        'sq_polotna' => 'decimal:2',
        'square_obrezkov' => 'decimal:2',
        'p_usadki_final' => 'decimal:3',
        'angle_final' => 'decimal:2',
        'curvilinear_length' => 'decimal:2',
        'inner_cutout_length' => 'decimal:2',
        'seam_length' => 'decimal:2',
        'seam_length_shrunk' => 'decimal:2',
        'seam' => 'boolean',
        'drawing_data' => 'array',
        'polotna_data' => 'array',
        'cuts_json' => 'array',
        'lines_length' => 'array',
        'optimized_data' => 'array',
    ];
    
    // Связи
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function client() {
        return $this->belongsTo(Client::class);
    }
    
    public function clientAddress() {
        return $this->belongsTo(ClientAddress::class);
    }
    
    public function room() {
        return $this->belongsTo(Room::class);
    }
    
    public function texture() {
        return $this->belongsTo(Texture::class);
    }
    
    public function manufacturer() {
        return $this->belongsTo(Manufacturer::class);
    }
    
    public function color() {
        return $this->belongsTo(Color::class);
    }
    
    public function material() {
        return $this->belongsTo(Material::class);
    }
    
    // Геометрические элементы
    public function walls() {
        return $this->hasMany(SketchWall::class);
    }
    
    public function diagonals() {
        return $this->hasMany(SketchDiagonal::class);
    }
    
    public function vertices() {
        return $this->hasMany(SketchVertex::class);
    }
    
    public function innerCutouts() {
        return $this->hasMany(SketchInnerCutout::class);
    }
    
    public function lighting() {
        return $this->hasMany(SketchLighting::class);
    }
    
    public function canvas() {
        return $this->hasMany(SketchCanvas::class);
    }
    
    public function seams() {
        return $this->hasMany(SketchSeam::class);
    }
    
    // Изображения
    public function images() {
        return $this->hasMany(Media::class)->whereNotNull('sketch_id');
    }
    
    // Смета
    public function estimate() {
        return $this->hasOne(Estimate::class);
    }
    
    public function estimates() {
        return $this->hasMany(Estimate::class);
    }
    
    // Scopes
    public function scopeByUser($query, $userId) {
        return $query->where('user_id', $userId);
    }
    
    public function scopeByClient($query, $clientId) {
        return $query->where('client_id', $clientId);
    }
    
    public function scopeCompleted($query) {
        return $query->where('status', 'completed');
    }
    
    public function scopeDraft($query) {
        return $query->where('status', 'draft');
    }
    
    public function scopeArchived($query) {
        return $query->where('status', 'archived');
    }
}
