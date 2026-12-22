<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMahasiswaRequest;
use App\Http\Requests\UpdateMahasiswaRequest;
use App\Http\Resources\MahasiswaResource;
use App\Models\Mahasiswa;
use Illuminate\Http\Request;

class MahasiswaController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['angkatan' => ['nullable', 'integer', 'between:0,9999']]);

        $perPage = min(max((int) $request->query('per_page', 5), 1), 50);
        $mahasiswa = Mahasiswa::query()
            ->when($request->filled('jurusan'),
                fn ($q) => $q->where('jurusan', $request->jurusan))
            ->when($request->filled('angkatan'),
                fn ($q) => $q->where('angkatan', $request->angkatan))
            ->when($request->filled('search'),
                fn ($q) => $q->where(function ($sub) use ($request) {
                    $sub->whereLike('nim', '%'.$request->search.'%')
                        ->orWhereLike('nama', '%'.$request->search.'%');
                }))
            ->orderBy('nim')->paginate($perPage)->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Daftar mahasiswa berhasil diambil.',
            'data'    => MahasiswaResource::collection($mahasiswa->items()),
            'meta'    => [
                'current_page' => $mahasiswa->currentPage(),
                'per_page'     => $mahasiswa->perPage(),
                'total'        => $mahasiswa->total(),
                'last_page'    => $mahasiswa->lastPage(),
            ],
        ]);
    }

    public function show(Mahasiswa $mahasiswa)
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail mahasiswa berhasil diambil.',
            'data'    => new MahasiswaResource($mahasiswa),
        ]);
    }

    // Idempotency-Key ditangani middleware EnsureIdempotency (lihat routes/api.php).
    public function store(StoreMahasiswaRequest $request)
    {
        $mahasiswa = Mahasiswa::create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Mahasiswa berhasil ditambahkan.',
            'data'    => (new MahasiswaResource($mahasiswa))->resolve(),
        ], 201);
    }

    public function update(UpdateMahasiswaRequest $request, Mahasiswa $mahasiswa)
    {
        $mahasiswa->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Mahasiswa berhasil diperbarui.',
            'data'    => new MahasiswaResource($mahasiswa->fresh()),
        ]);
    }

    public function destroy(Mahasiswa $mahasiswa)
    {
        $mahasiswa->delete();

        return response()->json([
            'success' => true,
            'message' => 'Mahasiswa berhasil dihapus.',
            'data'    => null,
        ]);
    }
}
