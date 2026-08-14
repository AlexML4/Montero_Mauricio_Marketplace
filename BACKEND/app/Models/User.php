<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'usuarios';

    public $timestamps = false;

    protected $fillable = ['nombre', 'email', 'password', 'rol_id', 'api_token'];

    protected $hidden = ['nombre', 'password', 'api_token'];

    protected $appends = ['name', 'role'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function roleRecord()
    {
        return $this->belongsTo(Role::class, 'rol_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'usuario_id');
    }

    public function getNameAttribute(): string
    {
        return $this->nombre;
    }

    public function getRoleAttribute(): string
    {
        $name = mb_strtolower((string) $this->roleRecord?->nombre);

        return $name === 'administrador' ? 'admin' : 'customer';
    }
}
