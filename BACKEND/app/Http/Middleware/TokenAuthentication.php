<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TokenAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        [$id, $plainToken] = array_pad(explode('|', (string) $token, 2), 2, null);
        $user = ctype_digit((string) $id) ? User::find((int) $id) : null;

        if (! $user || ! $plainToken || ! $user->api_token || ! hash_equals($user->api_token, hash('sha256', $plainToken))) {
            return response()->json(['message' => 'Debes iniciar sesión para realizar esta acción.'], 401);
        }

        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
