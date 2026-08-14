<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:usuarios,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.unique' => 'El correo ya está registrado.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
        ]);

        $customerRole = Role::firstOrCreate(['nombre' => 'Comprador']);
        $user = User::create([
            'nombre' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'rol_id' => $customerRole->id,
        ]);

        return response()->json($this->issueToken($user), 201);
    }

    public function login(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $user = User::where('email', strtolower($credentials['email']))->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'Correo o contraseña incorrectos.'], 422);
        }

        return response()->json($this->issueToken($user));
    }

    public function logout(Request $request)
    {
        $request->user()->forceFill(['api_token' => null])->save();

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $request->user()->only('id', 'name', 'email', 'role')]);
    }

    private function issueToken(User $user): array
    {
        $plainToken = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $plainToken)])->save();

        return [
            'message' => 'Sesión iniciada correctamente.',
            'token' => $user->id.'|'.$plainToken,
            'user' => $user->only('id', 'name', 'email', 'role'),
        ];
    }
}
