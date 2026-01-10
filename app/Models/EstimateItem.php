<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EstimateItem extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'estimate_id', 'type_of_work_id', 'material_id', 'kind_id', 'unit_id',
        'name', 'quantity', 'price_client', 'price_dealer', 'price_montage',
        'total_client', 'total_dealer', 'total_montage', 'order', 'notes'
    ];
    
    protected $casts = [
        'quantity' => 'decimal:3',
        'price_client' => 'decimal:2',
        'price_dealer' => 'decimal:2',
        'price_montage' => 'decimal:2',
        'total_client' => 'decimal:2',
        'total_dealer' => 'decimal:2',
        'total_montage' => 'decimal:2',
    ];
    
    // Связи
    public function estimate() {
        return $this->belongsTo(Estimate::class);
    }
    
    public function typeOfWork() {
        return $this->belongsTo(TypeOfWork::class);
    }
    
    public function material() {
        return $this->belongsTo(Material::class);
    }
    
    public function kind() {
        return $this->belongsTo(Kind::class);
    }
    
    public function unit() {
        return $this->belongsTo(Unit::class);
    }
    
    // Методы
    public function calculateTotals() {
        $this->total_client = $this->quantity * $this->price_client;
        if ($this->price_dealer) {
            $this->total_dealer = $this->quantity * $this->price_dealer;
        }
        if ($this->price_montage) {
            $this->total_montage = $this->quantity * $this->price_montage;
        }
        $this->save();
    }
    
    // Events
    protected static function booted() {
        static::saving(function ($item) {
            $item->calculateTotals();
        });
        
        static::saved(function ($item) {
            // Пересчитываем итоги сметы при изменении позиции
            if ($item->estimate) {
                $item->estimate->calculateTotals();
            }
        });
        
        static::deleted(function ($item) {
            // Пересчитываем итоги сметы при удалении позиции
            if ($item->estimate) {
                $item->estimate->calculateTotals();
            }
        });
    }
}

