<?php

namespace App\Services\Security;

use Exception;
use Illuminate\Support\Facades\Log;

class CryptoService
{
    protected string $cipher = 'AES-256-CBC';
    protected string $key;
    protected string $streamSecret;

    public function __construct()
    {
        $appKey = (string) config('app.key', '');
        if ($appKey === '' && app()->environment('production')) {
            throw new Exception('APP_KEY is required in production.');
        }

        if (str_starts_with($appKey, 'base64:')) {
            $this->key = substr(base64_decode(substr($appKey, 7)), 0, 32);
        } else {
            $this->key = substr(hash('sha256', $appKey, true), 0, 32);
        }

        $streamSecret = (string) config('services.stream.secret', '');
        $this->streamSecret = $streamSecret !== '' ? $streamSecret : hash('sha256', $this->key);
    }

    /**
     * Encrypts arbitrary payload array or string with AES-256-CBC and HMAC signature
     */
    public function encryptPayload(mixed $data): string
    {
        $plaintext = is_string($data) ? $data : json_encode($data);
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($this->cipher));
        $encrypted = openssl_encrypt($plaintext, $this->cipher, $this->key, OPENSSL_RAW_DATA, $iv);

        // HMAC signature for integrity and anti-tamper
        $hmac = hash_hmac('sha256', $iv . $encrypted, $this->key, true);

        return base64_encode($iv . $hmac . $encrypted);
    }

    /**
     * Decrypts encrypted payload and verifies HMAC signature
     */
    public function decryptPayload(string $payload): mixed
    {
        $raw = base64_decode($payload);
        $ivLength = openssl_cipher_iv_length($this->cipher);
        $hmacLength = 32;

        if (strlen($raw) < $ivLength + $hmacLength) {
            throw new Exception("Malformed encrypted payload");
        }

        $iv = substr($raw, 0, $ivLength);
        $hmac = substr($raw, $ivLength, $hmacLength);
        $encrypted = substr($raw, $ivLength + $hmacLength);

        // Verify HMAC
        $expectedHmac = hash_hmac('sha256', $iv . $encrypted, $this->key, true);
        if (!hash_equals($hmac, $expectedHmac)) {
            throw new Exception("Data tampering detected: HMAC verification failed");
        }

        $decrypted = openssl_decrypt($encrypted, $this->cipher, $this->key, OPENSSL_RAW_DATA, $iv);
        if ($decrypted === false) {
            throw new Exception("Decryption failed");
        }

        $json = json_decode($decrypted, true);
        return (json_last_error() === JSON_ERROR_NONE) ? $json : $decrypted;
    }

    /**
     * Generate secure, time-limited, signed streaming URL for protected media
     */
    public function generateSignedStreamUrl(string $mediaType, int $mediaId, ?int $userId = null, int $ttlMinutes = 30): string
    {
        $expires = time() + ($ttlMinutes * 60);
        $userKey = $userId ?? 0;

        // F-15 FIX: IP-binding removed. Mobile users change IP mid-session (carrier NAT, 4G/5G).
        // The user ID + HMAC + expiry TTL is sufficient to prevent replay abuse.
        $message = "stream:{$mediaType}:{$mediaId}:{$userKey}:{$expires}";
        $signature = hash_hmac('sha256', $message, $this->streamSecret);

        return route('api.v1.stream.play', [
            'type'    => $mediaType,
            'id'      => $mediaId,
            'expires' => $expires,
            'user'    => $userKey,
            'sig'     => $signature,
        ]);
    }

    public function validateSignedStream(string $mediaType, int $mediaId, int $expires, int $userId, string $signature): bool
    {
        if (time() > $expires) {
            Log::warning("Stream link expired for media {$mediaType}:{$mediaId}");
            return false;
        }

        // F-15 FIX: No IP in message — matches the generator above.
        $message = "stream:{$mediaType}:{$mediaId}:{$userId}:{$expires}";
        $expectedSignature = hash_hmac('sha256', $message, $this->streamSecret);

        return hash_equals($expectedSignature, $signature);
    }
}
