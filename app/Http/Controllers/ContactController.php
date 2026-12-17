<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ContactController extends Controller
{
    private const TABLE = '/rest/v1/contacts';

    private const COLUMNS = 'id,name,email,note,created_at';

    public function index(Request $request): JsonResponse
    {
        return $this->respond($this->supabase($request)->get(self::TABLE, ['select' => self::COLUMNS, 'order' => 'name.asc']));
    }

    public function store(Request $request): JsonResponse
    {
        $response = $this->supabase($request)
            ->withHeaders(['Prefer' => 'return=representation'])
            ->withQueryParameters(['select' => self::COLUMNS])
            ->post(self::TABLE, [$this->validated($request)]);

        return $this->respond($response, 201);
    }

    public function show(Request $request, int $contact): JsonResponse
    {
        $response = $this->supabase($request)->get(self::TABLE, ['select' => self::COLUMNS, 'id' => "eq.{$contact}"]);

        if ($response->successful() && $response->json() === []) {
            return response()->json(['error' => 'Kontak tidak ditemukan.'], 404);
        }

        return $this->respond($response, 200, fn (array $rows): array => $rows[0]);
    }

    public function update(Request $request, int $contact): JsonResponse
    {
        $response = $this->supabase($request)
            ->withHeaders(['Prefer' => 'return=representation'])
            ->withQueryParameters(['id' => "eq.{$contact}", 'select' => self::COLUMNS])
            ->patch(self::TABLE, $this->validated($request));

        return $this->respond($response);
    }

    public function destroy(Request $request, int $contact): JsonResponse
    {
        $response = $this->supabase($request)->withQueryParameters(['id' => "eq.{$contact}"])->delete(self::TABLE);

        return $response->failed() ? $this->respond($response) : response()->json(null, 204);
    }

    /**
     * Acts as the signed-in user so Supabase row level security limits rows to their own contacts.
     */
    private function supabase(Request $request): PendingRequest
    {
        return Http::supabase()->withToken((string) $request->bearerToken());
    }

    /**
     * @return array{name: string, email: string, note: ?string}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'required' => ':attribute wajib diisi.',
            'email' => 'Masukkan alamat email yang valid.',
            'max' => ':attribute maksimal :max karakter.',
            'not_regex' => ':attribute harus ditulis dalam satu baris.',
        ], ['name' => 'Nama', 'email' => 'Email', 'note' => 'Catatan']);
    }

    private function respond(Response $response, int $status = 200, ?callable $transform = null): JsonResponse
    {
        if ($response->failed()) {
            report($response->toException());

            return response()->json(['error' => 'Kontak belum bisa diproses. Silakan coba lagi nanti.'], 400);
        }

        $data = $response->json();

        return response()->json($transform ? $transform($data) : $data, $status);
    }
}
