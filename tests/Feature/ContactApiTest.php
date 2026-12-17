<?php

use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['services.supabase.url' => 'https://demo.supabase.co', 'services.supabase.key' => 'sb_publishable_test']);
});

/**
 * @param  array<string, mixed>  $responses
 */
function fakeSupabase(array $responses = []): void
{
    Http::preventStrayRequests();
    Http::fake([
        'demo.supabase.co/auth/v1/user' => fn (Request $request) => $request->hasHeader('Authorization', 'Bearer valid-token')
            ? Http::response(['id' => 'u1', 'email' => 'dina@example.com'])
            : Http::response(['msg' => 'invalid JWT'], 401),
        ...$responses,
    ]);
}

function authHeaders(): array
{
    return ['Authorization' => 'Bearer valid-token'];
}

/**
 * @return array{name: string, email: string, note: ?string}
 */
function contactData(array $overrides = []): array
{
    return array_replace(['name' => 'Raka', 'email' => 'raka@example.com', 'note' => 'Teman kampus'], $overrides);
}

test('contact endpoints reject a missing or invalid token', function () {
    fakeSupabase();

    $this->getJson('/api/contacts')->assertUnauthorized()->assertJson(['error' => 'Silakan masuk terlebih dahulu.']);
    $this->getJson('/api/contacts', ['Authorization' => 'Bearer bad'])->assertUnauthorized()->assertJson(['error' => 'Sesi kamu sudah berakhir. Silakan masuk kembali.']);
});

test('contacts are listed by name as the signed-in user so RLS applies', function () {
    fakeSupabase(['demo.supabase.co/rest/v1/contacts*' => Http::response([['id' => 1, ...contactData()]])]);

    $this->getJson('/api/contacts', authHeaders())->assertOk()->assertJsonPath('0.email', 'raka@example.com');

    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/rest/v1/contacts')
        && str_contains($request->url(), 'order=name.asc')
        && $request->hasHeader('apikey', 'sb_publishable_test')
        && $request->hasHeader('Authorization', 'Bearer valid-token'));
});

test('a contact is created with only validated fields', function () {
    fakeSupabase(['demo.supabase.co/rest/v1/contacts*' => Http::response([['id' => 5, ...contactData()]], 201)]);

    $this->postJson('/api/contacts', [...contactData(), 'id' => 99, 'user_id' => 'someone-else'], authHeaders())
        ->assertCreated()->assertJsonPath('0.id', 5);

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request->data() === [contactData()]
        && $request->hasHeader('Prefer', 'return=representation'));
});

test('the note is optional', function () {
    fakeSupabase(['demo.supabase.co/rest/v1/contacts*' => Http::response([['id' => 6, ...contactData(['note' => null])]], 201)]);

    $this->postJson('/api/contacts', contactData(['note' => null]), authHeaders())->assertCreated();
});

test('invalid contacts are rejected in Indonesian before reaching Supabase', function () {
    fakeSupabase();

    $this->postJson('/api/contacts', ['name' => "Raka\nX", 'email' => 'bukan-email', 'note' => str_repeat('a', 256)], authHeaders())
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'name' => 'Nama harus ditulis dalam satu baris.',
            'email' => 'Masukkan alamat email yang valid.',
            'note' => 'Catatan maksimal 255 karakter.',
        ]);

    Http::assertSentCount(1);
});

test('a single contact is shown or 404 when missing', function () {
    fakeSupabase([
        'demo.supabase.co/rest/v1/contacts?select=id%2Cname%2Cemail%2Cnote%2Ccreated_at&id=eq.1' => Http::response([['id' => 1, ...contactData()]]),
        'demo.supabase.co/rest/v1/contacts?select=id%2Cname%2Cemail%2Cnote%2Ccreated_at&id=eq.999' => Http::response([]),
    ]);

    $this->getJson('/api/contacts/1', authHeaders())->assertOk()->assertJson(['id' => 1, 'name' => 'Raka']);
    $this->getJson('/api/contacts/999', authHeaders())->assertNotFound()->assertJson(['error' => 'Kontak tidak ditemukan.']);
});

test('a contact is updated by id', function () {
    fakeSupabase(['demo.supabase.co/rest/v1/contacts*' => Http::response([['id' => 1, ...contactData(['note' => 'Sepupu'])]])]);

    $this->putJson('/api/contacts/1', contactData(['note' => 'Sepupu']), authHeaders())->assertOk()->assertJsonPath('0.note', 'Sepupu');

    Http::assertSent(fn (Request $request) => $request->method() === 'PATCH' && str_contains($request->url(), 'id=eq.1'));
});

test('a contact is deleted by id', function () {
    fakeSupabase(['demo.supabase.co/rest/v1/contacts*' => Http::response(null, 204)]);

    $this->deleteJson('/api/contacts/1', [], authHeaders())->assertNoContent();

    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && str_contains($request->url(), 'id=eq.1'));
});

test('supabase errors are reported and returned as a friendly 400', function () {
    Exceptions::fake();
    fakeSupabase(['demo.supabase.co/rest/v1/contacts*' => Http::response(['message' => 'permission denied'], 401)]);

    $this->getJson('/api/contacts', authHeaders())->assertStatus(400)
        ->assertJson(['error' => 'Kontak belum bisa diproses. Silakan coba lagi nanti.']);

    Exceptions::assertReported(RequestException::class);
});

test('the contacts page renders with realtime config', function () {
    $this->get('/contacts')->assertOk()
        ->assertSee('Kontak Penerima')
        ->assertSee('account.js')
        ->assertSee('name="supabase-key" content="sb_publishable_test"', false);
});

test('the postcard form prefills the recipient from a contact link', function () {
    $this->get('/?to=raka@example.com')->assertOk()->assertSee('value="raka@example.com"', false);
});
