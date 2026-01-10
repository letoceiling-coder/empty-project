<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unit extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = ['name', 'short_name'];
    
    // Связи
    public function typesOfWork() {
        return $this->hasMany(TypeOfWork::class);
    }
    
    public function estimateItems() {
        return $this->hasMany(EstimateItem::class);
    }
}
