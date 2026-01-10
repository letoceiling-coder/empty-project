<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SketchDiagonal extends Model
{
    use HasFactory;
    
    protected $fillable = ['sketch_id', 'geometry_data', 'length', 'order', 'fixed'];
    
    protected $casts = [
        'geometry_data' => 'array',
        'length' => 'decimal:2',
        'fixed' => 'boolean',
    ];
    
    public function sketch() {
        return $this->belongsTo(Sketch::class);
    }
}
