<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SketchWall extends Model
{
    use HasFactory;
    
    protected $fillable = ['sketch_id', 'geometry_data', 'length', 'order', 'name'];
    
    protected $casts = [
        'geometry_data' => 'array',
        'length' => 'decimal:2',
    ];
    
    public function sketch() {
        return $this->belongsTo(Sketch::class);
    }
}
