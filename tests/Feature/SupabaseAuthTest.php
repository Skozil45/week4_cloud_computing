<?php

use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['services.supabase.url' => 'https://demo.supabase.co', 'services.supabase.key' => 'sb_publishable_test']);
    Http::preventStrayRequests();
});

test('register signs up with display name and email redirect', function () {
    Http::fake(['demo.supabase.co/auth/v1/signup*' => Http::response(['id' => 'u1', 'email' => 'budi@example.com'])]);

    $this->postJson('/api/auth/register', ['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'secret123'])
        ->assertOk()
        ->assertJson(['redirect' => route('verify'), 'user' => ['email' => 'budi@example.com']]);

    Http::assertSent(fn (Request $request) => $request['data'] === ['display_name' => 'Budi']
        && str_contains($request->url(), 'redirect_to='.urlencode(route('login'))));
});

test('register validates input', function () {
    $this->postJson('/api/auth/register', ['name' => '', 'email' => 'nope', 'password' => '1'])
        ->assertUnprocessable()->assertJsonValidationErrors([
            'name' => 'Nama wajib diisi.',
            'email' => 'Masukkan alamat email yang valid.',
            'password' => 'Kata sandi minimal 6 karakter.',
        ]);
});

test('login returns tokens', function () {
    Http::fake(['demo.supabase.co/auth/v1/token*' => Http::response(['access_token' => 'a', 'refresh_token' => 'r', 'user' => ['id' => 'u1']])]);

    $this->postJson('/api/auth/login', ['email' => 'budi@example.com', 'password' => 'secret123'])
        ->assertOk()->assertJson(['access_token' => 'a', 'refresh_token' => 'r']);

    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'grant_type=password'));
});

test('known supabase auth errors are translated', function (string $code, string $message) {
    Http::fake(['demo.supabase.co/auth/v1/token*' => Http::response(['error_code' => $code, 'msg' => 'english'], 400)]);

    $this->postJson('/api/auth/login', ['email' => 'budi@example.com', 'password' => 'wrong'])
        ->assertStatus(400)->assertJson(['error' => $message]);
})->with([
    ['invalid_credentials', 'Email atau kata sandi salah.'],
    ['email_not_confirmed', 'Email belum diverifikasi. Buka tautan verifikasi di kotak masuk kamu.'],
]);

test('unknown supabase auth errors are reported with a generic message', function () {
    Exceptions::fake();
    Http::fake(['demo.supabase.co/auth/v1/signup*' => Http::response(['error_code' => 'unexpected_failure'], 500)]);

    $this->postJson('/api/auth/register', ['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'secret123'])
        ->assertStatus(400)->assertJson(['error' => 'Permintaan belum berhasil. Silakan coba lagi nanti.']);

    Exceptions::assertReported(RequestException::class);
});

test('me returns the current user and logout revokes the token', function () {
    Http::fake([
        'demo.supabase.co/auth/v1/user' => Http::response(['id' => 'u1', 'email' => 'budi@example.com']),
        'demo.supabase.co/auth/v1/logout' => Http::response(null, 204),
    ]);
    $headers = ['Authorization' => 'Bearer user-token'];

    $this->getJson('/api/auth/me', $headers)->assertOk()->assertJsonPath('user.email', 'budi@example.com');
    $this->postJson('/api/auth/logout', [], $headers)->assertOk();

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/auth/v1/logout') && $request->hasHeader('Authorization', 'Bearer user-token'));
});

test('me requires a token', function () {
    $this->getJson('/api/auth/me')->assertUnauthorized();
});

test('auth pages render', function (string $path, string $text) {
    $this->get($path)->assertOk()->assertSee($text);
})->with([
    ['/login', 'Masuk Akun'],
    ['/register', 'Daftar Akun'],
    ['/verify', 'Verifikasi Email'],
]);
