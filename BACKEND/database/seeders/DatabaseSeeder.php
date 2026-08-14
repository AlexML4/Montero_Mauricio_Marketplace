<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminRole = Role::firstOrCreate(['nombre' => 'Administrador']);
        Role::firstOrCreate(['nombre' => 'Vendedor']);
        Role::firstOrCreate(['nombre' => 'Comprador']);
        $technology = Category::firstOrCreate(['nombre' => 'Tecnología'], ['descripcion' => 'Gadgets y computadoras']);
        $fashion = Category::firstOrCreate(['nombre' => 'Ropa y Moda'], ['descripcion' => 'Calzado y prendas']);

        $owner = User::whereHas('roleRecord', fn ($query) => $query->where('nombre', 'Administrador'))->first();
        if (! $owner && $password = env('SEED_ADMIN_PASSWORD')) {
            $owner = User::create([
                'nombre' => 'Administrador',
                'email' => env('SEED_ADMIN_EMAIL', 'admin@ut.edu.mx'),
                'password' => $password,
                'rol_id' => $adminRole->id,
            ]);
        }

        if (! $owner) {
            $this->command?->warn('No se sembraron productos: define SEED_ADMIN_PASSWORD para crear el propietario inicial.');

            return;
        }

        $laptop = Product::updateOrCreate(['titulo' => 'Laptop Gamer'], [
            'descripcion' => 'Equipo con 16 GB de RAM, SSD de 512 GB y gráficos dedicados.',
            'precio' => 18500,
            'stock' => 5,
            'imagen_url' => 'https://drive.google.com/thumbnail?id=1go_JB2BvZFga-dpg_klIQ3V0cre2YNXi&sz=w1200',
            'activo' => true,
            'usuario_id' => $owner->id,
        ]);
        $laptop->categories()->sync([$technology->id]);
        $shoes = Product::updateOrCreate(['titulo' => 'Tenis Deportivos'], [
            'descripcion' => 'Calzado cómodo para uso diario y entrenamiento.',
            'precio' => 1200,
            'stock' => 15,
            'imagen_url' => 'https://drive.google.com/thumbnail?id=1s9TFiaPTjbg7QVl_d9R2xEw80tEr_iAE&sz=w1200',
            'activo' => true,
            'usuario_id' => $owner->id,
        ]);
        $shoes->categories()->sync([$fashion->id]);

        if ($password = env('SEED_ADMIN_PASSWORD')) {
            User::updateOrCreate(['email' => env('SEED_ADMIN_EMAIL', 'admin@ut.edu.mx')], [
                'nombre' => 'Administrador',
                'password' => $password,
                'rol_id' => $adminRole->id,
            ]);
        }
    }
}
