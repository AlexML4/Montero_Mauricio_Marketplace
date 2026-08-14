<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_buy_and_recover_order_history(): void
    {
        $category = Category::create(['nombre' => 'Tecnología']);
        $sellerRole = Role::create(['nombre' => 'Vendedor']);
        $seller = User::create(['nombre' => 'Vendedor', 'email' => 'seller@example.com', 'password' => 'segura123', 'rol_id' => $sellerRole->id]);
        $product = Product::create([
            'titulo' => 'Teclado',
            'descripcion' => 'Teclado mecánico para pruebas.',
            'precio' => 850,
            'stock' => 4,
            'activo' => true,
            'usuario_id' => $seller->id,
        ]);
        $product->categories()->sync([$category->id]);

        $registration = $this->postJson('/api/register', [
            'name' => 'Mauricio',
            'email' => 'mauricio@example.com',
            'password' => 'segura123',
            'password_confirmation' => 'segura123',
        ])->assertCreated()->assertJsonPath('user.role', 'customer');

        $token = $registration->json('token');
        $this->withToken($token)->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated()->assertJsonPath('order.total', '1700.00');

        $buyer = User::where('email', 'mauricio@example.com')->firstOrFail();
        $this->assertDatabaseHas('pedidos', ['usuario_id' => $buyer->id, 'total' => 1700]);
        $this->assertDatabaseHas('detalle_pedido', ['nombre_producto' => 'Teclado', 'cantidad' => 2, 'precio_unitario' => 850]);
        $this->assertDatabaseHas('productos', ['id' => $product->id, 'stock' => 2]);

        $this->withToken($token)->getJson('/api/orders')
            ->assertOk()->assertJsonPath('orders.0.items.0.product_name', 'Teclado');
    }

    public function test_admin_controls_products_and_customer_is_forbidden(): void
    {
        $category = Category::create(['nombre' => 'Hogar']);
        $customerRole = Role::create(['nombre' => 'Comprador']);
        $adminRole = Role::create(['nombre' => 'Administrador']);
        $customerToken = $this->tokenFor(User::create([
            'nombre' => 'Cliente', 'email' => 'cliente@example.com', 'password' => 'segura123', 'rol_id' => $customerRole->id,
        ]));
        $adminToken = $this->tokenFor(User::create([
            'nombre' => 'Admin', 'email' => 'admin@example.com', 'password' => 'segura123', 'rol_id' => $adminRole->id,
        ]));
        $payload = [
            'category_id' => $category->id, 'name' => 'Lámpara', 'description' => 'Lámpara de escritorio.',
            'price' => 450, 'stock' => 8, 'active' => true,
        ];

        $this->withToken($customerToken)->postJson('/api/products', $payload)->assertForbidden();
        $productId = $this->withToken($adminToken)->postJson('/api/products', $payload)
            ->assertCreated()->json('product.id');
        $this->withToken($adminToken)->putJson("/api/products/{$productId}", [...$payload, 'price' => 475])
            ->assertOk()->assertJsonPath('product.price', '475.00');
        $this->withToken($adminToken)->deleteJson("/api/products/{$productId}")->assertOk();
        $this->assertDatabaseHas('productos', ['id' => $productId, 'activo' => false]);
    }

    public function test_validation_and_authentication_errors_are_safe(): void
    {
        Category::create(['nombre' => 'Accesorios']);
        $this->getJson('/api/categories')->assertOk()->assertJsonPath('categories.0.name', 'Accesorios');
        $this->postJson('/api/register', [])->assertUnprocessable();
        $this->postJson('/api/login', ['email' => 'bad-email', 'password' => 'x'])->assertUnprocessable();
        $this->postJson('/api/orders', ['items' => []])->assertUnauthorized();
    }

    private function tokenFor(User $user): string
    {
        $plain = 'test-token-'.$user->id;
        $user->forceFill(['api_token' => hash('sha256', $plain)])->save();

        return $user->id.'|'.$plain;
    }
}
