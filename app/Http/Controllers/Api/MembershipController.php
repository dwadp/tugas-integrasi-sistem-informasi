<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\MembershipPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MembershipController extends Controller
{
    public function plans()
    {
        return response()->json(['success' => true, 'data' => MembershipPlan::orderBy('id')->get()]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'mahasiswa_id'       => ['bail', 'required', 'integer', 'exists:mahasiswas,id'],
            'membership_plan_id' => ['bail', 'required', 'integer', 'exists:membership_plans,id'],
        ]);

        $membership = Membership::create([...$validated, 'status' => 'pending']);

        return response()->json($membership->load(['mahasiswa', 'plan']), 201);
    }

    public function show(Membership $membership)
    {
        return response()->json($membership->load(['mahasiswa', 'plan']));
    }

    /** Buat order_id + Snap transaction di Midtrans Sandbox. Harga diambil dari DB, bukan dari client. */
    public function pay(Membership $membership)
    {
        $serverKey = config('services.midtrans.server_key');
        if (! $serverKey) {
            return response()->json(['message' => 'MIDTRANS_SERVER_KEY belum diisi di .env.'], 503);
        }
        if ($membership->status !== 'pending') {
            return response()->json(['message' => 'Membership tidak berstatus pending.'], 409);
        }

        $membership->loadMissing(['mahasiswa', 'plan']);
        $orderId = 'MEM-'.$membership->id.'-'.now()->timestamp;
        $membership->update(['order_id' => $orderId, 'status' => 'pending']);

        $base = config('services.midtrans.is_production')
            ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';

        $res = Http::withBasicAuth($serverKey, '')->acceptJson()
            ->post("$base/snap/v1/transactions", [
                'transaction_details' => [
                    'order_id'     => $orderId,
                    'gross_amount' => $membership->plan->harga,
                ],
                'customer_details' => ['first_name' => $membership->mahasiswa->nama],
            ]);

        if ($res->failed()) {
            return response()->json([
                'message'  => 'Gagal membuat transaksi Midtrans.',
                'midtrans' => $res->json(),
            ], 502);
        }

        $membership->update(['snap_token' => $res->json('token')]);

        return response()->json([
            'order_id'     => $orderId,
            'snap_token'   => $res->json('token'),
            'redirect_url' => $res->json('redirect_url'),
        ]);
    }
}
