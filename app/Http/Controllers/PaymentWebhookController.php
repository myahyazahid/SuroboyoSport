<?php

namespace App\Http\Controllers;

use App\Services\Payments\InvalidSignatureException;
use App\Services\QrisPaymentService;
use App\Support\PaymentMethods;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Notifikasi pembayaran dari payment gateway. URL: {APP_URL}/webhooks/payment/{gateway} */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $gateway, QrisPaymentService $payments): JsonResponse
    {
        $driver = PaymentMethods::gateway();

        // Tetap diproses walau admin mematikan QRIS: pembayaran yang sudah terjadi harus tercatat.
        if (! $driver || $driver->name() !== $gateway) {
            return response()->json(['message' => 'Gateway tidak dikenal'], 404);
        }

        try {
            $notification = $driver->parseNotification($request);
        } catch (InvalidSignatureException $e) {
            Log::warning('Webhook pembayaran ditolak', ['gateway' => $gateway, 'ip' => $request->ip(), 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Signature tidak valid'], 403);
        }

        $result = $payments->handle($notification);
        Log::info('Webhook pembayaran', ['gateway' => $gateway, 'order_id' => $notification->orderId, 'status' => $notification->status, 'result' => $result]);

        return response()->json(['message' => 'OK', 'result' => $result]);
    }
}
