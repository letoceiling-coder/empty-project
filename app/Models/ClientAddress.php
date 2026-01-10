<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClientAddress extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = [
        'client_id', 'user_id', 'address', 'city', 'postal_code',
        'latitude', 'longitude', 'notes', 'is_default'
    ];
    
    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'is_default' => 'boolean',
    ];
    
    // Связи
    public function client() {
        return $this->belongsTo(Client::class);
    }
    
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function rooms() {
        return $this->hasMany(Room::class);
    }
    
    public function sketches() {
        return $this->hasMany(Sketch::class);
    }
}
