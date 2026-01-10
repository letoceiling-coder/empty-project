<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = ['client_address_id', 'user_id', 'name', 'description'];
    
    // Связи
    public function clientAddress() {
        return $this->belongsTo(ClientAddress::class);
    }
    
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function sketches() {
        return $this->hasMany(Sketch::class);
    }
}
