<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TypeOfWork extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = [
        'user_id', 'name', 'group_id', 'kind_id', 'unit_id',
        'price', 'price_dealer', 'price_montage',
        'description', 'order', 'active'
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
    
    public function group() {
        return $this->belongsTo(Group::class);
    }
    
    public function kind() {
        return $this->belongsTo(Kind::class);
    }
    
    public function unit() {
        return $this->belongsTo(Unit::class);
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
    
    // Получить работу для конкретного пользователя (приоритет личных)
    public static function getForUser($name, $groupId, $kindId, $userId) {
        // Сначала ищем личную работу
        $personal = static::where('user_id', $userId)
            ->where('name', $name)
            ->where('group_id', $groupId)
            ->where('kind_id', $kindId)
            ->first();
        
        if ($personal) {
            return $personal;
        }
        
        // Если личной нет, возвращаем общую
        return static::whereNull('user_id')
            ->where('name', $name)
            ->where('group_id', $groupId)
            ->where('kind_id', $kindId)
            ->first();
    }
}
