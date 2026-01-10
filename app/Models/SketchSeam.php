<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SketchSeam extends Model
{
    use HasFactory;
    
    protected $fillable = ['sketch_id', 'geometry_data', 'length', 'length_shrunk', 'order'];
    
    protected $casts = [
        'geometry_data' => 'array',
        'length' => 'decimal:2',
        'length_shrunk' => 'decimal:2',
    ];
    
    public function sketch() {
        return $this->belongsTo(Sketch::class);
    }
}

