<?php

use App\Http\Controllers\Api\MembershipController;
use App\Http\Controllers\Api\MidtransWebhookController;
use App\Http\Controllers\Api\V1\MahasiswaController;
use App\Http\Middleware\EnsureIdempotency;
use Illuminate\Support\Facades\Route;

// id harus angka; selain itu 404 (PostgreSQL menolak teks pada kolom bigint)
Route::pattern('mahasiswa', '[0-9]{1,18}');
Route::pattern('membership', '[0-9]{1,18}');

// ---- Bab 1: REST API versi 1 -> /api/v1/mahasiswa ----
Route::prefix('v1')->group(function () {
    Route::post('mahasiswa', [MahasiswaController::class, 'store'])
        ->middleware(EnsureIdempotency::class);
    Route::apiResource('mahasiswa', MahasiswaController::class)->except(['store']);
});

// ---- Bab 3: membership + webhook Midtrans ----
Route::get('mahasiswa', [MahasiswaController::class, 'index']);
Route::get('membership-plans', [MembershipController::class, 'plans']);
Route::post('memberships', [MembershipController::class, 'store']);
Route::get('memberships/{membership}', [MembershipController::class, 'show']);
Route::post('memberships/{membership}/pay', [MembershipController::class, 'pay']);

Route::post('webhooks/midtrans', [MidtransWebhookController::class, 'handle']);
