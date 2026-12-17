<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class SupabaseAuthenticate
{
    /**
     * Reject requests without a valid Supabase access token and expose the user as the `supabase_user` attribute.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['error' => 'Silakan masuk terlebih dahulu.'], 401);
        }

        $response = Http::supabase()->withToken($token)->get('/auth/v1/user');

        if ($response->failed()) {
            return response()->json(['error' => 'Sesi kamu sudah berakhir. Silakan masuk kembali.'], 401);
        }

        $request->attributes->set('supabase_user', $response->json());

        return $next($request);
    }
}
