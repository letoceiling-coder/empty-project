<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SketchCanvas extends Model
{
    use HasFactory;
    
    protected $fillable = ['sketch_id', 'geometry_data', 'cuts_data', 'coordinates', 'area', 'length', 'order'];
    
    protected $casts = [
        'geometry_data' => 'array',
        'cuts_data' => 'array',
        'coordinates' => 'array',
        'area' => 'decimal:2',
        'length' => 'decimal:2',
    ];
    
    public function sketch() {
        return $this->belongsTo(Sketch::class);
    }
}

