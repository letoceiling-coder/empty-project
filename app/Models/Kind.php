<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kind extends Model
{
    use HasFactory;
    
    protected $fillable = ['name', 'meaning'];
    
    // Связи
    public function typesOfWork() {
        return $this->hasMany(TypeOfWork::class);
    }
    
    public function estimateItems() {
        return $this->hasMany(EstimateItem::class);
    }
}
