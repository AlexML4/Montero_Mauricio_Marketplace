<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categorias,id'],
            'include_inactive' => ['nullable', 'boolean'],
        ]);

        $query = Product::with('categories')->orderBy('titulo');
        $canSeeInactive = $request->boolean('include_inactive') && $this->authenticatedAdmin($request);
        if (! $canSeeInactive) {
            $query->where('activo', true);
        }
        if ($request->filled('search')) {
            $term = mb_strtolower(trim((string) $request->string('search')));
            $query->where(function ($builder) use ($term) {
                $builder->whereRaw('LOWER(titulo) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(descripcion) LIKE ?', ["%{$term}%"]);
            });
        }
        if ($request->filled('category_id')) {
            $categoryId = $request->integer('category_id');
            $query->whereHas('categories', fn ($builder) => $builder->where('categorias.id', $categoryId));
        }

        return response()->json(['products' => $query->get()]);
    }

    public function show(Product $product)
    {
        if (! $product->active) {
            abort(404, 'Producto no disponible.');
        }

        return response()->json(['product' => $product->load('categories')]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $product = Product::create($this->databaseValues($data, $request->user()->id));
        $product->categories()->sync([$data['category_id']]);

        return response()->json(['message' => 'Producto registrado.', 'product' => $product->load('categories')], 201);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request);
        $product->update($this->databaseValues($data));
        $product->categories()->sync([$data['category_id']]);

        return response()->json(['message' => 'Producto actualizado.', 'product' => $product->load('categories')]);
    }

    public function destroy(Product $product)
    {
        $product->update(['activo' => false]);

        return response()->json(['message' => 'Producto desactivado.']);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:categorias,id'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'description' => ['required', 'string', 'min:5', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:9999999.99'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'image_url' => ['nullable', 'url:http,https', 'max:2048'],
            'active' => ['sometimes', Rule::in([true, false, 0, 1, '0', '1'])],
        ]);
    }

    private function databaseValues(array $data, ?int $userId = null): array
    {
        $values = [
            'titulo' => $data['name'],
            'descripcion' => $data['description'],
            'precio' => $data['price'],
            'stock' => $data['stock'],
            'imagen_url' => $data['image_url'] ?? null,
            'activo' => $data['active'] ?? true,
        ];
        if ($userId) {
            $values['usuario_id'] = $userId;
        }

        return $values;
    }

    private function authenticatedAdmin(Request $request): bool
    {
        $token = $request->bearerToken();
        [$id, $plain] = array_pad(explode('|', (string) $token, 2), 2, null);
        $user = ctype_digit((string) $id) ? User::find((int) $id) : null;

        return $user && $plain && $user->role === 'admin' && hash_equals((string) $user->api_token, hash('sha256', $plain));
    }
}
