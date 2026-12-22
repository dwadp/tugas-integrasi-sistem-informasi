<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request)
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $f) {
            if (! $request->filled($f)) {
                return response()->json(['message' => "Field $f wajib ada."], 400);
            }
        }

        // 1. Verifikasi signature: SHA512(order_id + status_code + gross_amount + ServerKey)
        $expected = hash('sha512',
            $request->order_id.$request->status_code.$request->gross_amount
            .config('services.midtrans.server_key'));

        if (! hash_equals($expected, (string) $request->signature_key)) {
            Log::warning('Webhook Midtrans: signature tidak valid', ['order_id' => $request->order_id]);

            return response()->json(['message' => 'Invalid signature'], 403);
        }

        // 2. Idempotent + atomik: kunci baris agar notifikasi ganda tidak aktivasi dua kali
        return DB::transaction(function () use ($request) {
            $membership = Membership::with('plan')
                ->where('order_id', $request->order_id)->lockForUpdate()->first();

            if (! $membership) {
                Log::error('Webhook Midtrans: order_id tidak ditemukan', ['order_id' => $request->order_id]);

                return response()->json(['message' => 'Order not found'], 404);
            }

            if ((int) round((float) $request->gross_amount) !== (int) $membership->plan->harga) {
                return response()->json(['message' => 'Gross amount tidak sesuai'], 400);
            }

            // Sudah diproses sebelumnya -> abaikan (tidak memperpanjang end_date)
            if ($membership->status !== 'pending') {
                return response()->json(['message' => 'Notification already processed']);
            }

            $status = $request->transaction_status;
            $fraud = $request->input('fraud_status');
            $paid = $status === 'settlement' || ($status === 'capture' && in_array($fraud, [null, 'accept'], true));

            if ($paid) {
                $membership->update([
                    'status'     => 'active',
                    'start_date' => now()->toDateString(),
                    'end_date'   => now()->addDays($membership->plan->durasi_hari)->toDateString(),
                ]);
            } elseif (in_array($status, ['deny', 'cancel', 'expire', 'failure'], true)) {
                $membership->update(['status' => 'expired']);
            }
            // status 'pending' dari Midtrans: tidak ada perubahan

            return response()->json(['message' => 'Notification processed']);
        });
    }
}
