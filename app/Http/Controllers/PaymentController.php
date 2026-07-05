<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\BakongService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    /**
     * Display the checkout dashboard with demo products.
     */
    public function index()
    {
        $products = [
            [
                'id' => 1,
                'name' => 'Developer Sticker Pack',
                'description' => 'A cool pack of waterproof tech stickers to customize your workspace laptop.',
                'price' => 0.01,
                'image' => 'https://images.unsplash.com/photo-1572945281869-8f33e141efdb?q=80&w=300&auto=format&fit=crop',
            ],
            [
                'id' => 2,
                'name' => 'Premium Candy',
                'description' => 'A sweet organic candy made with local Cambodian honey and tropical fruits.',
                'price' => 0.10,
                'image' => 'https://images.unsplash.com/photo-1581798459219-318e76aecc7b?q=80&w=300&auto=format&fit=crop',
            ],
            [
                'id' => 3,
                'name' => 'Custom Developer Keycap',
                'description' => 'A single high-quality resin keycap featuring the local developers community logo.',
                'price' => 0.50,
                'image' => 'https://images.unsplash.com/photo-1618384887929-16ec33fab9ef?q=80&w=300&auto=format&fit=crop',
            ],
            [
                'id' => 4,
                'name' => 'Cambodian Mondulkiri Coffee (Sample Pack)',
                'description' => 'A single-cup sample drip bag of organic dark roast Mondulkiri coffee beans.',
                'price' => 1.00,
                'image' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?q=80&w=300&auto=format&fit=crop',
            ],
        ];

        return view('checkout', compact('products'));
    }

    /**
     * Create order and generate dynamic KHQR code in multiple formats.
     */
    public function checkout(Request $request)
    {
        $request->validate([
            'product_name' => 'required|string',
            'total_price' => 'required|numeric|min:0.01',
            'currency' => 'required|string|in:USD,KHR',
        ]);

        $bakongAccountId = env('BAKONG_ACCOUNT_ID', 'merchant_name@retail');
        $merchantName = env('BAKONG_MERCHANT_NAME', 'Demo Shop');
        $merchantCity = env('BAKONG_MERCHANT_CITY', 'Phnom Penh');

        // Generate unique external reference
        $externalRef = 'TXN_' . time() . '_' . strtoupper(bin2hex(random_bytes(3)));

        // Generate all 4 formats
        $qrPayloads = [];
        $md5Hashes = [];

        for ($type = 1; $type <= 4; $type++) {
            $qr = BakongService::generateKHQR(
                $bakongAccountId,
                $merchantName,
                $merchantCity,
                $request->total_price,
                $request->currency,
                $externalRef,
                $type
            );
            $qrPayloads[$type] = $qr;
            $md5Hashes[$type] = md5($qr);
        }

        // We use format 2 (Individual with Acquiring Bank) as default
        $defaultQr = $qrPayloads[2];
        $defaultMd5 = $md5Hashes[2];

        // Generate dynamic Bakong deeplink (shortLink)
        $deeplink = BakongService::generateDeeplink($defaultQr);

        // Save order to SQLite storing the generated JSON payloads and MD5 hashes
        $order = Order::create([
            'product_name' => $request->product_name,
            'total_price' => $request->total_price,
            'currency' => $request->currency,
            'external_ref' => $externalRef,
            'md5_hash' => json_encode($md5Hashes),
            'qr_payload' => json_encode($qrPayloads),
            'deeplink' => $deeplink,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'order' => $order,
            'qr_payloads' => $qrPayloads,
            'md5_hashes' => $md5Hashes,
            'deeplink' => $deeplink,
        ]);
    }

    /**
     * Fetch order status. If pending, query Bakong API checking the pre-calculated MD5 hashes.
     */
    public function status($id)
    {
        $order = Order::findOrFail($id);

        if ($order->status === 'pending') {
            $bakongAccountId = env('BAKONG_ACCOUNT_ID', 'merchant_name@retail');
            
            // Decode the stored MD5 hashes and QR payloads
            $md5Hashes = json_decode($order->md5_hash, true);
            $qrPayloads = json_decode($order->qr_payload, true);

            if (is_array($md5Hashes)) {
                // Check each format variant using its stored, fixed MD5 hash
                foreach ($md5Hashes as $type => $md5) {
                    $apiResult = BakongService::checkTransactionByMd5($md5);

                    if ($apiResult['success'] && isset($apiResult['data'])) {
                        $resData = $apiResult['data'];
                        Log::info("Bakong API Polling result for format {$type} (MD5: {$md5}):", ['resData' => $resData]);

                        $responseCode = $resData['responseCode'] ?? ($resData['code'] ?? null);
                        $responseMsg = $resData['responseMessage'] ?? ($resData['message'] ?? '');

                        if (($responseCode === 0 || $responseCode === '0' || ($resData['status']['code'] ?? null) === 0) && isset($resData['data'])) {
                            $txnData = $resData['data'];
                            
                            $recipientMatch = strtolower(trim($txnData['toAccountId'] ?? '')) === strtolower(trim($bakongAccountId));
                            $amountMatch = abs(floatval($txnData['amount'] ?? 0) - floatval($order->total_price)) < 0.001;
                            
                            if ($recipientMatch && $amountMatch) {
                                // Update database to single paid values
                                $order->update([
                                    'status' => 'paid',
                                    'md5_hash' => $md5,
                                    'qr_payload' => $qrPayloads[$type] ?? null
                                ]);
                                Log::info("Order ID {$order->id} marked as PAID via status polling (format {$type}).");
                                break; // Exit loop, payment found!
                            } else {
                                Log::warning("Bakong payment verification mismatch for format {$type}:", [
                                    'order_id' => $order->id,
                                    'expected_recipient' => $bakongAccountId,
                                    'actual_recipient' => $txnData['toAccountId'] ?? null,
                                    'expected_amount' => $order->total_price,
                                    'actual_amount' => $txnData['amount'] ?? null,
                                ]);
                            }
                        }
                    }
                }
            } else {
                // Fallback for older orders with single MD5
                $apiResult = BakongService::checkTransactionByMd5($order->md5_hash);
                if ($apiResult['success'] && isset($apiResult['data'])) {
                    $resData = $apiResult['data'];
                    $responseCode = $resData['responseCode'] ?? ($resData['code'] ?? null);
                    if (($responseCode === 0 || $responseCode === '0' || ($resData['status']['code'] ?? null) === 0) && isset($resData['data'])) {
                        $txnData = $resData['data'];
                        $recipientMatch = strtolower(trim($txnData['toAccountId'] ?? '')) === strtolower(trim($bakongAccountId));
                        $amountMatch = abs(floatval($txnData['amount'] ?? 0) - floatval($order->total_price)) < 0.001;
                        if ($recipientMatch && $amountMatch) {
                            $order->update(['status' => 'paid']);
                        }
                    }
                }
            }
        }

        return response()->json([
            'success' => true,
            'order' => $order,
        ]);
    }

    /**
     * Webhook callback from Bakong.
     */
    public function webhook(Request $request)
    {
        Log::info('Bakong Webhook received:', $request->all());

        $request->validate([
            'external_ref' => 'required|string',
            'status' => 'required|string',
        ]);

        if (strtoupper($request->status) === 'SUCCESS') {
            $order = Order::where('external_ref', $request->external_ref)->first();
            if ($order) {
                if ($order->status !== 'paid') {
                    $order->update(['status' => 'paid']);
                    Log::info("Order ID {$order->id} marked as PAID via webhook.");
                }
                return response()->json([
                    'success' => true,
                    'message' => 'Order updated successfully.',
                ]);
            }
            return response()->json([
                'success' => false,
                'message' => 'Order not found for ref: ' . $request->external_ref,
            ], 404);
        }

        return response()->json([
            'success' => false,
            'message' => 'Transaction was not successful.',
        ], 400);
    }

    /**
     * Simulate a webhook call for local development and testing.
     */
    public function simulateWebhook(Request $request)
    {
        $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
        ]);

        $order = Order::findOrFail($request->order_id);

        // Construct mock request pointing to webhook
        $webhookRequest = new Request();
        $webhookRequest->replace([
            'external_ref' => $order->external_ref,
            'status' => 'SUCCESS',
            'amount' => $order->total_price,
            'currency' => $order->currency,
        ]);

        return $this->webhook($webhookRequest);
    }
}
