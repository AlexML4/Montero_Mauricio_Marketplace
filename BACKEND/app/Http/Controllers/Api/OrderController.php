<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user()->orders()
            ->with('items')
            ->orderByDesc('fecha')
            ->get();

        return response()->json(['orders' => $orders]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:productos,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ], ['items.min' => 'No se puede finalizar un carrito vacío.']);

        $order = DB::transaction(function () use ($data, $request) {
            $order = Order::create(['usuario_id' => $request->user()->id, 'total' => 0, 'estado' => 'Confirmado', 'fecha' => now()]);
            $total = 0;

            foreach ($data['items'] as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                if (! $product->active) {
                    throw ValidationException::withMessages(['items' => "El producto {$product->name} ya no está disponible."]);
                }
                if ($product->stock < $item['quantity']) {
                    throw ValidationException::withMessages(['items' => "Stock insuficiente para {$product->name}."]);
                }

                $subtotal = round((float) $product->price * $item['quantity'], 2);
                $order->items()->create([
                    'producto_id' => $product->id,
                    'nombre_producto' => $product->name,
                    'cantidad' => $item['quantity'],
                    'precio_unitario' => $product->price,
                    'subtotal' => $subtotal,
                ]);
                $product->decrement('stock', $item['quantity']);
                $total += $subtotal;
            }

            $order->update(['total' => round($total, 2)]);

            return $order->load('items');
        });

        return response()->json(['message' => 'Pedido generado correctamente.', 'order' => $order], 201);
    }
}
