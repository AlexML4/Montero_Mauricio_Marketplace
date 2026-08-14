<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $table = 'pedidos';

    public $timestamps = false;

    protected $fillable = ['usuario_id', 'total', 'estado', 'fecha'];

    protected $hidden = ['usuario_id', 'estado', 'fecha'];

    protected $appends = ['status', 'created_at'];

    protected function casts(): array
    {
        return ['total' => 'decimal:2', 'fecha' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class, 'pedido_id');
    }

    public function getStatusAttribute(): string
    {
        return $this->estado;
    }

    public function getCreatedAtAttribute(): ?string
    {
        return $this->fecha?->toISOString();
    }
}
