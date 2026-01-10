<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SketchInnerCutout extends Model
{
    use HasFactory;
    
    protected $fillable = ['sketch_id', 'geometry_data', 'type', 'length', 'area', 'order'];
    
    protected $casts = [
        'geometry_data' => 'array',
        'length' => 'decimal:2',
        'area' => 'decimal:2',
    ];
    
    public function sketch() {
        return $this->belongsTo(Sketch::class);
    }
}
