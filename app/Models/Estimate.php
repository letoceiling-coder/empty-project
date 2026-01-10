<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Estimate extends Model
{
    use HasFactory, SoftDeletes;
    
    protected $fillable = [
        'sketch_id', 'user_id', 'client_id',
        'title', 'description',
        'total_client', 'total_dealer', 'total_montage',
        'status', 'date', 'valid_until', 'notes'
    ];
    
    protected $casts = [
        'total_client' => 'decimal:2',
        'total_dealer' => 'decimal:2',
        'total_montage' => 'decimal:2',
        'date' => 'date',
        'valid_until' => 'date',
    ];
    
    // Связи
    public function sketch() {
        return $this->belongsTo(Sketch::class);
    }
    
    public function user() {
        return $this->belongsTo(User::class);
    }
    
    public function client() {
        return $this->belongsTo(Client::class);
    }
    
    public function items() {
        return $this->hasMany(EstimateItem::class)->orderBy('order');
    }
    
    // Методы
    public function calculateTotals() {
        $this->total_client = $this->items()->sum('total_client');
        $this->total_dealer = $this->items()->sum('total_dealer');
        $this->total_montage = $this->items()->sum('total_montage');
        $this->save();
    }
    
    // Scopes
    public function scopeByClient($query, $clientId) {
        return $query->where('client_id', $clientId);
    }
    
    public function scopeByStatus($query, $status) {
        return $query->where('status', $status);
    }
    
    public function scopeDraft($query) {
        return $query->where('status', 'draft');
    }
    
    public function scopeApproved($query) {
        return $query->where('status', 'approved');
    }
}

