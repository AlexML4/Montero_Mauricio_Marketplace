<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $table = 'categorias';

    public $timestamps = false;

    protected $fillable = ['nombre', 'descripcion'];

    protected $hidden = ['nombre', 'pivot'];

    protected $appends = ['name'];

    public function products()
    {
        return $this->belongsToMany(Product::class, 'producto_categoria', 'categoria_id', 'producto_id');
    }

    public function getNameAttribute(): string
    {
        return $this->nombre;
    }
}
