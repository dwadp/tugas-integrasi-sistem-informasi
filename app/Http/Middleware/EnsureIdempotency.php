<?php

namespace App\Http\Middleware;

use App\Models\IdempotencyKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Idempotency untuk POST. Dijalankan SEBELUM validasi FormRequest, karena jika
 * validasi (unique:nim) jalan lebih dulu, request ulang yang sama akan selalu
 * ditolak 422 dan tidak pernah bisa "replay" response 201 yang tersimpan.
 */
class EnsureIdempotency
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');
        if (! $key) {
            return response()->json([
                'success' => false,
                'message' => 'Header Idempotency-Key wajib diisi.',
                'data'    => null,
            ], 400);
        }

        $payload = $request->only(['nim', 'nama', 'angkatan', 'jurusan']);
        ksort($payload);
        $hash = hash('sha256', json_encode($payload));

        $saved = IdempotencyKey::where('key', $key)->first();
        if ($saved) {
            if ($saved->request_hash !== $hash) {
                return response()->json([
                    'success' => false,
                    'message' => 'Idempotency-Key telah dipakai untuk payload berbeda.',
                    'data'    => null,
                ], 409);
            }

            return response()->json($saved->response_body, $saved->status_code)
                ->header('Idempotency-Replayed', 'true');
        }

        $response = $next($request);

        // Hanya simpan hasil sukses (201); request invalid boleh dicoba ulang dengan key sama.
        if ($response->getStatusCode() === 201) {
            IdempotencyKey::create([
                'key'           => $key,
                'request_hash'  => $hash,
                'response_body' => json_decode($response->getContent(), true),
                'status_code'   => 201,
            ]);
        }

        return $response->header('Idempotency-Replayed', 'false');
    }
}
