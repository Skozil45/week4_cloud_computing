<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class SupabaseAuthController extends Controller
{
    /**
     * Supabase Auth `error_code` values translated for the user.
     *
     * @var array<string, string>
     */
    private const ERRORS = [
        'invalid_credentials' => 'Email atau kata sandi salah.',
        'email_not_confirmed' => 'Email belum diverifikasi. Buka tautan verifikasi di kotak masuk kamu.',
        'user_already_exists' => 'Email ini sudah terdaftar. Silakan masuk.',
        'email_exists' => 'Email ini sudah terdaftar. Silakan masuk.',
        'weak_password' => 'Kata sandi terlalu lemah. Gunakan kombinasi yang lebih kuat.',
        'over_email_send_rate_limit' => 'Terlalu banyak permintaan email. Coba lagi beberapa menit lagi.',
        'over_request_rate_limit' => 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.',
        'email_address_invalid' => 'Alamat email tidak dapat digunakan.',
    ];

    /**
     * @var array<string, string>
     */
    private const MESSAGES = [
        'required' => ':attribute wajib diisi.',
        'email' => 'Masukkan alamat email yang valid.',
        'max' => ':attribute maksimal :max karakter.',
        'min' => ':attribute minimal :min karakter.',
        'not_regex' => ':attribute harus ditulis dalam satu baris.',
    ];

    /**
     * @var array<string, string>
     */
    private const ATTRIBUTES = ['name' => 'Nama', 'email' => 'Email', 'password' => 'Kata sandi'];

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', 'min:6', 'max:72'],
        ], self::MESSAGES, self::ATTRIBUTES);

        $response = Http::supabase()
            ->withQueryParameters(['redirect_to' => route('login')])
            ->post('/auth/v1/signup', [
                'email' => $data['email'],
                'password' => $data['password'],
                'data' => ['display_name' => $data['name']],
            ]);

        if ($response->failed()) {
            return $this->error($response);
        }

        return response()->json([
            'message' => 'Pendaftaran berhasil. Silakan verifikasi email kamu.',
            'redirect' => route('verify'),
            'user' => $response->json('user') ?? $response->json(),
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], self::MESSAGES, self::ATTRIBUTES);

        $response = Http::supabase()
            ->withQueryParameters(['grant_type' => 'password'])
            ->post('/auth/v1/token', $data);

        if ($response->failed()) {
            return $this->error($response);
        }

        return response()->json([
            'message' => 'Berhasil masuk.',
            'access_token' => $response->json('access_token'),
            'refresh_token' => $response->json('refresh_token'),
            'user' => $response->json('user'),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->attributes->get('supabase_user')]);
    }

    public function logout(Request $request): JsonResponse
    {
        $response = Http::supabase()->withToken((string) $request->bearerToken())->post('/auth/v1/logout');

        if ($response->failed()) {
            return $this->error($response);
        }

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    private function error(Response $response): JsonResponse
    {
        $message = self::ERRORS[$response->json('error_code')] ?? null;

        if (! $message) {
            report($response->toException());
            $message = 'Permintaan belum berhasil. Silakan coba lagi nanti.';
        }

        return response()->json(['error' => $message], 400);
    }
}
