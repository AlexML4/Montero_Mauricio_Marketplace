<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'productos';

    public $timestamps = false;

    protected $fillable = ['titulo', 'descripcion', 'precio', 'stock', 'usuario_id', 'imagen_url', 'activo'];

    protected $hidden = ['titulo', 'precio', 'imagen_url', 'activo', 'usuario_id', 'categories'];

    protected $appends = ['name', 'price', 'image_url', 'active', 'category_id', 'category'];

    protected function casts(): array
    {
        return ['precio' => 'decimal:2', 'activo' => 'boolean'];
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'producto_categoria', 'producto_id', 'categoria_id');
    }

    public function getNameAttribute(): string
    {
        return $this->titulo;
    }

    public function getPriceAttribute(): string
    {
        return $this->precio;
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->imagen_url;
    }

    public function getActiveAttribute(): bool
    {
        return (bool) $this->activo;
    }

    public function getCategoryIdAttribute(): ?int
    {
        return $this->categoryValue()?->id;
    }

    public function getCategoryAttribute(): ?Category
    {
        return $this->categoryValue();
    }

    private function categoryValue(): ?Category
    {
        return $this->relationLoaded('categories') ? $this->categories->first() : $this->categories()->first();
    }
}
