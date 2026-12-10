<?php

namespace App\Http\Middleware;

use App\Services\Security\CryptoService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifySignedStream
{
    protected CryptoService $cryptoService;

    public function __construct(CryptoService $cryptoService)
    {
        $this->cryptoService = $cryptoService;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $mediaType = $request->route('type');
        $mediaId = (int) $request->route('id');
        $expires = (int) $request->query('expires');
        $userId = (int) $request->query('user', 0);
        $sig = (string) $request->query('sig');

        if (!$sig || !$expires || !$mediaType || !$mediaId) {
            return response()->json([
                'success' => false,
                'message' => 'Missing cryptographic signature or expiration parameter.',
            ], 403);
        }

        if (!$this->cryptoService->validateSignedStream($mediaType, $mediaId, $expires, $userId, $sig)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired media signature. Tampering prevented.',
            ], 403);
        }

        return $next($request);
    }
}
