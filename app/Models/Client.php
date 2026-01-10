<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = ['user_id', 'name', 'phone', 'email', 'notes'];
    
    // Связи
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function addresses() {
        return $this->hasMany(ClientAddress::class);
    }
    
    public function sketches() {
        return $this->hasMany(Sketch::class);
    }
    
    public function estimates() {
        return $this->hasMany(Estimate::class);
    }
}
