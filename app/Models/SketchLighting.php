<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SketchLighting extends Model
{
    use HasFactory;
    
    protected $fillable = ['sketch_id', 'geometry_data', 'type', 'order', 'notes'];
    
    protected $casts = [
        'geometry_data' => 'array',
    ];
    
    public function sketch() {
        return $this->belongsTo(Sketch::class);
    }
}

