<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $table = 'detalle_pedido';

    public $timestamps = false;

    protected $fillable = ['producto_id', 'nombre_producto', 'cantidad', 'precio_unitario', 'subtotal'];

    protected $hidden = ['pedido_id', 'producto_id', 'nombre_producto', 'cantidad', 'precio_unitario'];

    protected $appends = ['product_id', 'product_name', 'quantity', 'unit_price'];

    protected function casts(): array
    {
        return ['precio_unitario' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'producto_id');
    }

    public function getProductIdAttribute(): ?int
    {
        return $this->producto_id;
    }

    public function getProductNameAttribute(): string
    {
        return $this->nombre_producto;
    }

    public function getQuantityAttribute(): int
    {
        return $this->cantidad;
    }

    public function getUnitPriceAttribute(): string
    {
        return $this->precio_unitario;
    }
}
