<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class BakongService
{
    /**
     * Generate an EMVCo compliant dynamic KHQR payload.
     */
    public static function generateKHQR(
        string $bakongId,
        string $name,
        string $city,
        float $amount,
        string $currency = 'USD',
        ?string $billNumber = null,
        int $formatType = 1
    ): string {
        $payload = '';

        // Tag 00: Payload Format Indicator (01)
        $payload .= '000201';

        // Tag 01: Point of Initiation Method (12 for dynamic/amount)
        $payload .= '010212';

        if ($formatType === 1) {
            // Tag 29: Merchant Account Information (Individual)
            // Subtag 00: Bakong Account ID
            $sub00 = '00' . str_pad(strlen($bakongId), 2, '0', STR_PAD_LEFT) . $bakongId;
            $sub29 = $sub00;
            $payload .= '29' . str_pad(strlen($sub29), 2, '0', STR_PAD_LEFT) . $sub29;
        } elseif ($formatType === 2) {
            // Tag 29: Merchant Account Information (Individual) with Acquiring Bank
            // Subtag 00: Bakong Account ID
            // Subtag 02: Acquiring Bank Name
            $sub00 = '00' . str_pad(strlen($bakongId), 2, '0', STR_PAD_LEFT) . $bakongId;
            $bankName = self::getAcquiringBankName($bakongId);
            $sub02 = '02' . str_pad(strlen($bankName), 2, '0', STR_PAD_LEFT) . $bankName;
            $sub29 = $sub00 . $sub02;
            $payload .= '29' . str_pad(strlen($sub29), 2, '0', STR_PAD_LEFT) . $sub29;
        } elseif ($formatType === 3) {
            // Tag 30: Merchant Account Information (Merchant) - Simple
            // Subtag 00: GUID
            // Subtag 01: Bakong ID as Merchant ID
            $guid = 'kh.gov.nbc.bakong';
            $sub00 = '00' . str_pad(strlen($guid), 2, '0', STR_PAD_LEFT) . $guid;
            $sub01 = '01' . str_pad(strlen($bakongId), 2, '0', STR_PAD_LEFT) . $bakongId;
            $sub30 = $sub00 . $sub01;
            $payload .= '30' . str_pad(strlen($sub30), 2, '0', STR_PAD_LEFT) . $sub30;
        } else {
            // Tag 30: Merchant Account Information (Merchant) with Acquiring Bank
            // Subtag 00: GUID
            // Subtag 01: Bakong ID as Merchant ID
            // Subtag 02: Acquiring Bank Name
            $guid = 'kh.gov.nbc.bakong';
            $sub00 = '00' . str_pad(strlen($guid), 2, '0', STR_PAD_LEFT) . $guid;
            $sub01 = '01' . str_pad(strlen($bakongId), 2, '0', STR_PAD_LEFT) . $bakongId;
            $bankName = self::getAcquiringBankName($bakongId);
            $sub02 = '02' . str_pad(strlen($bankName), 2, '0', STR_PAD_LEFT) . $bankName;
            $sub30 = $sub00 . $sub01 . $sub02;
            $payload .= '30' . str_pad(strlen($sub30), 2, '0', STR_PAD_LEFT) . $sub30;
        }

        // Tag 52: Merchant Category Code (5999 for retail)
        $payload .= '52045999';

        // Tag 53: Transaction Currency (840 for USD, 116 for KHR)
        $currencyCode = (strtoupper($currency) === 'KHR') ? '116' : '840';
        $payload .= '5303' . $currencyCode;

        // Tag 54: Transaction Amount
        $formattedAmount = number_format($amount, 2, '.', '');
        $payload .= '54' . str_pad(strlen($formattedAmount), 2, '0', STR_PAD_LEFT) . $formattedAmount;

        // Tag 58: Country Code (KH)
        $payload .= '5802KH';

        // Tag 59: Merchant Name
        // Limit merchant name length to 25 to be safe
        $trimmedName = substr($name, 0, 25);
        $payload .= '59' . str_pad(strlen($trimmedName), 2, '0', STR_PAD_LEFT) . $trimmedName;

        // Tag 60: Merchant City
        $trimmedCity = substr($city, 0, 15);
        $payload .= '60' . str_pad(strlen($trimmedCity), 2, '0', STR_PAD_LEFT) . $trimmedCity;

        // Tag 62: Additional Data Field (e.g., Bill Number / Ref Label)
        if ($billNumber) {
            $sub62 = '01' . str_pad(strlen($billNumber), 2, '0', STR_PAD_LEFT) . $billNumber;
            $payload .= '62' . str_pad(strlen($sub62), 2, '0', STR_PAD_LEFT) . $sub62;
        }

        // Tag 99: Time Stamp Template (Required for Dynamic QR)
        $nowMs = round(microtime(true) * 1000);
        $expiryMs = $nowMs + (2 * 3600 * 1000); // 2 hours expiration
        $sub99_00 = '0013' . $nowMs;
        $sub99_01 = '0113' . $expiryMs;
        $sub99 = $sub99_00 . $sub99_01;
        $payload .= '99' . str_pad(strlen($sub99), 2, '0', STR_PAD_LEFT) . $sub99;

        // Tag 63: CRC Template
        $payload .= '6304';

        // Compute and append CRC
        $crc = self::computeCrc16($payload);
        $payload .= $crc;

        return $payload;
    }

    /**
     * Compute CRC-16/CCITT-FALSE Checksum.
     */
    private static function computeCrc16(string $str): string
    {
        $crc = 0xFFFF;
        for ($i = 0; $i < strlen($str); $i++) {
            $x = (($crc >> 8) ^ ord($str[$i])) & 0xFF;
            $x ^= $x >> 4;
            $crc = (($crc << 8) ^ ($x << 12) ^ ($x << 5) ^ $x) & 0xFFFF;
        }
        return sprintf('%04X', $crc);
    }

    /**
     * Get the acquiring bank name based on the Bakong ID domain.
     */
    public static function getAcquiringBankName(string $bakongId): string
    {
        $parts = explode('@', $bakongId);
        if (count($parts) < 2) {
            return 'Bakong';
        }
        $domain = strtolower(trim($parts[1]));
        switch ($domain) {
            case 'aclb':
                return 'ACLEDA Bank';
            case 'aba':
            case 'abab':
                return 'ABA Bank';
            case 'cnbk':
                return 'Canadia Bank';
            case 'spab':
                return 'Sathapana Bank';
            case 'wing':
                return 'Wing Bank';
            default:
                return ucfirst($domain);
        }
    }

    /**
     * Get the active access token, using env token first, renewing if needed.
     */
    public static function getAccessToken(): ?string
    {
        // Try to get token from cache
        $cachedToken = Cache::get('bakong_api_token');
        if ($cachedToken) {
            return $cachedToken;
        }

        // Fallback to env token
        $envToken = env('BAKONG_API_TOKEN');
        if ($envToken) {
            Cache::put('bakong_api_token', $envToken, now()->addDays(3));
            return $envToken;
        }

        // If no token, renew it
        $newToken = self::renewToken();
        if ($newToken) {
            Cache::put('bakong_api_token', $newToken, now()->addDays(3));
        }
        return $newToken;
    }

    /**
     * Call Bakong API to renew token.
     */
    public static function renewToken(): ?string
    {
        $email = env('BAKONG_MERCHANT_EMAIL', 'sovannus@gmail.com');
        $apiUrl = env('BAKONG_API_URL', 'https://sit-api-bakong.nbc.gov.kh');
        $endpoint = rtrim($apiUrl, '/') . '/v1/renew_token';

        Log::info('Attempting to renew Bakong API token for email: ' . $email);

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])
            ->timeout(5)
            ->post($endpoint, [
                'email' => $email,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $responseCode = $data['responseCode'] ?? ($data['code'] ?? null);
                if (($responseCode === 0 || $responseCode === '0') && isset($data['data']['token'])) {
                    $token = $data['data']['token'];
                    Log::info('Bakong API token renewed successfully.');
                    return $token;
                }
            }

            Log::error('Bakong token renewal failed:', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
        } catch (\Exception $e) {
            Log::error('Exception during Bakong token renewal:', [
                'message' => $e->getMessage()
            ]);
        }
        return null;
    }

    /**
     * Generate dynamic short deeplink from QR payload.
     */
    public static function generateDeeplink(string $qrPayload): ?string
    {
        $token = self::getAccessToken();
        $apiUrl = env('BAKONG_API_URL', 'https://sit-api-bakong.nbc.gov.kh');
        $endpoint = rtrim($apiUrl, '/') . '/v1/generate_deeplink_by_qr';

        try {
            $requestBody = [
                'qr' => $qrPayload,
                'sourceInfo' => [
                    'appIconUrl' => 'https://bakong.nbc.org.kh/images/logo.svg',
                    'appName' => 'Bakong',
                    'appDeepLinkCallback' => 'https://bakong.nbc.org.kh/',
                ]
            ];

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json',
            ])
            ->timeout(5)
            ->post($endpoint, $requestBody);

            // Handle token expiration (401 Unauthorized)
            if ($response->status() === 401) {
                Log::warning('Bakong API returned 401. Renewing token and retrying...');
                Cache::forget('bakong_api_token');
                $newToken = self::renewToken();
                if ($newToken) {
                    Cache::put('bakong_api_token', $newToken, now()->addDays(3));
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $newToken,
                        'Content-Type' => 'application/json',
                    ])
                    ->timeout(5)
                    ->post($endpoint, $requestBody);
                }
            }

            if ($response->successful()) {
                $data = $response->json();
                $responseCode = $data['responseCode'] ?? ($data['code'] ?? null);
                if (($responseCode === 0 || $responseCode === '0') && isset($data['data']['shortLink'])) {
                    return $data['data']['shortLink'];
                }
            }

            Log::warning('Bakong generate deeplink failed:', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
        } catch (\Exception $e) {
            Log::error('Exception during Bakong deeplink generation:', [
                'message' => $e->getMessage()
            ]);
        }
        return null;
    }

    /**
     * Check transaction status on the Bakong Sandbox API using MD5 hash.
     */
    public static function checkTransactionByMd5(string $md5Hash): array
    {
        $token = self::getAccessToken();
        $apiUrl = env('BAKONG_API_URL', 'https://sit-api-bakong.nbc.gov.kh');
        $endpoint = rtrim($apiUrl, '/') . '/v1/check_transaction_by_md5';

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json',
            ])
            ->timeout(5)
            ->post($endpoint, [
                'md5' => $md5Hash,
            ]);

            // Handle token expiration (401 Unauthorized)
            if ($response->status() === 401) {
                Log::warning('Bakong API returned 401 on status check. Renewing token and retrying...');
                Cache::forget('bakong_api_token');
                $newToken = self::renewToken();
                if ($newToken) {
                    Cache::put('bakong_api_token', $newToken, now()->addDays(3));
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $newToken,
                        'Content-Type' => 'application/json',
                    ])
                    ->timeout(5)
                    ->post($endpoint, [
                        'md5' => $md5Hash,
                    ]);
                }
            }

            if ($response->successful()) {
                $data = $response->json();
                Log::info('Bakong check transaction response:', ['data' => $data]);
                return [
                    'success' => true,
                    'data' => $data,
                ];
            }

            Log::warning('Bakong API returned non-200 status:', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'success' => false,
                'message' => 'API responded with status: ' . $response->status(),
                'code' => $response->status(),
            ];
        } catch (\Exception $e) {
            Log::error('Exception during Bakong transaction status check:', [
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Connection failed: ' . $e->getMessage(),
            ];
        }
    }
}
