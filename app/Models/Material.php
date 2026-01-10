<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Material extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = [
        'user_id', 'texture_id', 'manufacturer_id', 'color_id', 'width',
        'name', 'price', 'price_dealer', 'price_montage', 'active'
    ];
    
    protected $casts = [
        'price' => 'decimal:2',
        'price_dealer' => 'decimal:2',
        'price_montage' => 'decimal:2',
    ];
    
    // Связи
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function texture() {
        return $this->belongsTo(Texture::class);
    }
    
    public function manufacturer() {
        return $this->belongsTo(Manufacturer::class);
    }
    
    public function color() {
        return $this->belongsTo(Color::class);
    }
    
    public function sketches() {
        return $this->hasMany(Sketch::class);
    }
    
    public function estimateItems() {
        return $this->hasMany(EstimateItem::class);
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
    
    // Получить цену для конкретного пользователя (приоритет личных цен)
    public static function getForUser($textureId, $manufacturerId, $colorId, $width, $userId) {
        // Сначала ищем личный материал
        $personal = static::where('user_id', $userId)
            ->where('texture_id', $textureId)
            ->where('manufacturer_id', $manufacturerId)
            ->where('color_id', $colorId)
            ->where('width', $width)
            ->first();
        
        if ($personal) {
            return $personal;
        }
        
        // Если личного нет, возвращаем общий
        return static::whereNull('user_id')
            ->where('texture_id', $textureId)
            ->where('manufacturer_id', $manufacturerId)
            ->where('color_id', $colorId)
            ->where('width', $width)
            ->first();
    }
}
