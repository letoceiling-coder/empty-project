<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Manufacturer extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = ['user_id', 'name', 'slug', 'description', 'logo', 'active'];
    
    // Связи
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function textures() {
        return $this->belongsToMany(Texture::class, 'manufacturer_texture');
    }
    
    public function materials() {
        return $this->hasMany(Material::class);
    }
    
    public function sketches() {
        return $this->hasMany(Sketch::class);
    }
    
    // Scope методы для прав доступа
    public function scopeForUser($query, $userId) {
        return $query->where(function($q) use ($userId) {
            $q->where('user_id', $userId)->orWhereNull('user_id');
        });
    }
    
    public function scopeGlobal($query) {
        return $query->whereNull('user_id');
    }
    
    public function scopePersonal($query, $userId) {
        return $query->where('user_id', $userId);
    }
    
    // Проверка прав
    public function isGlobal() {
        return is_null($this->user_id);
    }
    
    public function belongsToUser($userId) {
        return $this->user_id == $userId;
    }
    
    public function canEdit($userId) {
        return $this->user_id == $userId;
    }
}
