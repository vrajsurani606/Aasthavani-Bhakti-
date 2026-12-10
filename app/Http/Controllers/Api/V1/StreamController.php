<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AudioTrack;
use App\Models\Episode;
use App\Services\Security\CryptoService;
use App\Services\Subscription\EntitlementService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StreamController extends Controller
{
    protected CryptoService $cryptoService;
    protected EntitlementService $entitlementService;

    public function __construct(CryptoService $cryptoService, EntitlementService $entitlementService)
    {
        $this->cryptoService = $cryptoService;
        $this->entitlementService = $entitlementService;
    }

    /**
     * Request a time-limited, signed streaming playback URL
     * Server verifies entitlement first!
     */
    public function getStreamUrl(Request $request, string $type, int $id): JsonResponse
    {
        $user = $request->user('sanctum');

        if ($type === 'episode') {
            $episode = Episode::findOrFail($id);
            if ($episode->is_premium && !$this->entitlementService->canAccessEpisode($user, $episode)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Subscription required to stream this premium episode.',
                    'error_code' => 'PREMIUM_REQUIRED',
                ], 403);
            }
        } elseif ($type === 'audio') {
            $track = AudioTrack::findOrFail($id);
            if ($track->is_premium && !$this->entitlementService->canAccessAudio($user, $track)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Subscription required to stream this premium audio.',
                    'error_code' => 'PREMIUM_REQUIRED',
                ], 403);
            }
        } else {
            return response()->json(['success' => false, 'message' => 'Invalid media type'], 400);
        }

        $signedUrl = $this->cryptoService->generateSignedStreamUrl(
            $type,
            $id,
            $user?->id,
            (int) env('STREAM_URL_EXPIRY_MINUTES', 30)
        );

        return response()->json([
            'success' => true,
            'data' => [
                'stream_url' => $signedUrl,
                'expires_in_minutes' => (int) env('STREAM_URL_EXPIRY_MINUTES', 30),
            ],
        ]);
    }

    /**
     * Secure Stream Playback Handler
     * Validates cryptographic signature via VerifySignedStream middleware
     */
    public function play(Request $request, string $type, int $id)
    {
        $mediaUrl = null;
        $mime = 'video/mp4';

        if ($type === 'episode') {
            $episode = Episode::findOrFail($id);
            $mediaUrl = $episode->video_url;
            $mime = 'video/mp4';
        } elseif ($type === 'audio') {
            $track = AudioTrack::findOrFail($id);
            $mediaUrl = $track->audio_url;
            $mime = 'audio/mpeg';
        }

        if (!$mediaUrl) {
            return response()->json(['success' => false, 'message' => 'Media file not configured'], 404);
        }

        // If local disk file path exists in storage:
        $storagePath = storage_path('app/' . ltrim($mediaUrl, '/'));
        if (file_exists($storagePath)) {
            $response = new BinaryFileResponse($storagePath);
            $response->headers->set('Content-Type', $mime);
            $response->headers->set('Accept-Ranges', 'bytes');
            return $response;
        }

        // If public asset path exists:
        $publicPath = public_path(ltrim($mediaUrl, '/'));
        if (file_exists($publicPath)) {
            $response = new BinaryFileResponse($publicPath);
            $response->headers->set('Content-Type', $mime);
            $response->headers->set('Accept-Ranges', 'bytes');
            return $response;
        }

        // External stream (e.g., CDN / HLS / S3):
        return redirect()->away($mediaUrl);
    }
}
