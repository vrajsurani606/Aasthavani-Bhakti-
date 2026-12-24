<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\AudioTrack;
use App\Models\Episode;
use App\Models\User;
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
        $user = $request->user('sanctum') ?? $request->user();
        if ($user && ! $user->is_active) {
            return response()->json(['success' => false, 'message' => 'Account suspended.'], 403);
        }

        if ($type === 'episode') {
            $episode = Episode::where('status', 'published')
                ->whereHas('series', fn ($q) => $q->where('status', 'published'))
                ->findOrFail($id);
            if ($episode->is_premium && ! $this->entitlementService->canAccessEpisode($user, $episode)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Subscription required to stream this premium episode.',
                    'error_code' => 'PREMIUM_REQUIRED',
                ], 403);
            }
        } elseif ($type === 'audio') {
            $track = AudioTrack::where('status', 'published')->findOrFail($id);
            if ($track->is_premium && ! $this->entitlementService->canAccessAudio($user, $track)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Subscription required to stream this premium audio.',
                    'error_code' => 'PREMIUM_REQUIRED',
                ], 403);
            }
        } else {
            return response()->json(['success' => false, 'message' => 'Invalid media type'], 400);
        }

        if ($user && ! $user->isStaff()) {
            $sub = $this->entitlementService->getActiveSubscription($user);
            $maxDevices = max(1, (int) ($sub?->plan?->max_devices ?? 4));
            $currentDeviceId = trim((string) ($request->header('X-Device-Id') ?: $request->input('device_id', '')));
            if ($currentDeviceId === '') {
                $ua = substr((string) ($request->userAgent() ?? 'client'), 0, 120);
                $currentDeviceId = 'client_' . substr(hash('sha256', $user->id . '|' . $ua), 0, 24);
            }
            $allowed = \Illuminate\Support\Facades\DB::transaction(function () use ($user, $currentDeviceId, $maxDevices, $request) {
                $known = $user->devices()->where('device_id', $currentDeviceId)->exists();
                if ($known) {
                    $user->devices()->where('device_id', $currentDeviceId)->update(['last_active_at' => now()]);
                    return true;
                }
                if ($user->devices()->lockForUpdate()->count() >= $maxDevices) {
                    return false;
                }
                $user->devices()->create([
                    'device_id' => $currentDeviceId,
                    'device_type' => $request->hasSession() ? 'web' : 'android',
                    'device_name' => substr((string) ($request->userAgent() ?? 'Client Device'), 0, 120),
                    'ip_address' => $request->ip(),
                    'last_active_at' => now(),
                ]);
                return true;
            });
            if (! $allowed) {
                return response()->json([
                    'success' => false,
                    'message' => "Maximum device limit ({$maxDevices}) reached for your membership.",
                    'error_code' => 'DEVICE_LIMIT_EXCEEDED',
                ], 403);
            }
        }

        $expiryMinutes = max(5, (int) (AppSetting::get('stream_expiry_minutes') ?: config('services.stream.expiry_minutes', 30)));
        $signedUrl = $this->cryptoService->generateSignedStreamUrl(
            $type,
            $id,
            $user?->id,
            $expiryMinutes
        );

        return response()->json([
            'success' => true,
            'data' => [
                'stream_url' => $signedUrl,
                'expires_in_minutes' => $expiryMinutes,
            ],
        ]);
    }

    /**
     * Secure Stream Playback Handler
     * Validates cryptographic signature via VerifySignedStream middleware + re-verifies active entitlement
     */
    public function play(Request $request, string $type, int $id)
    {
        $mediaUrl = null;
        $mime = 'video/mp4';
        $uid = (int) $request->query('user', 0);
        $signedUser = $uid > 0 ? User::find($uid) : ($request->user('sanctum') ?? $request->user());

        if ($signedUser && ! $signedUser->is_active) {
            return response()->json(['success' => false, 'message' => 'Account suspended.', 'error_code' => 'ACCOUNT_SUSPENDED'], 403);
        }

        if ($type === 'episode') {
            $episode = Episode::where('status', 'published')
                ->whereHas('series', fn ($q) => $q->where('status', 'published'))
                ->findOrFail($id);
            if ($episode->is_premium && (! $signedUser || ! $this->entitlementService->canAccessEpisode($signedUser, $episode))) {
                return response()->json(['success' => false, 'message' => 'Active membership required to stream.', 'error_code' => 'PREMIUM_REQUIRED'], 403);
            }
            $mediaUrl = $episode->video_url;
            $mime = ($episode->media_type === 'audio')
                ? (str_ends_with(strtolower((string) $mediaUrl), '.wav') ? 'audio/wav' : 'audio/mpeg')
                : 'video/mp4';
        } elseif ($type === 'audio') {
            $track = AudioTrack::where('status', 'published')->findOrFail($id);
            if ($track->is_premium && (! $signedUser || ! $this->entitlementService->canAccessAudio($signedUser, $track))) {
                return response()->json(['success' => false, 'message' => 'Active membership required to stream.', 'error_code' => 'PREMIUM_REQUIRED'], 403);
            }
            $mediaUrl = $track->audio_url;
            $mime = str_ends_with(strtolower((string) $mediaUrl), '.wav') ? 'audio/wav' : 'audio/mpeg';
        }

        if (! $mediaUrl || str_contains($mediaUrl, "\0") || str_contains($mediaUrl, '..')) {
            return response()->json(['success' => false, 'message' => 'Media file not configured or invalid path'], 404);
        }

        // Strict canonical containment check inside storage/app or public/
        $storageRoot = realpath(storage_path('app'));
        $storageCandidate = realpath(storage_path('app/' . ltrim($mediaUrl, '/')));
        if ($storageRoot && $storageCandidate && str_starts_with($storageCandidate, $storageRoot . DIRECTORY_SEPARATOR) && is_file($storageCandidate)) {
            $response = new BinaryFileResponse($storageCandidate);
            $response->headers->set('Content-Type', $mime);
            $response->headers->set('Accept-Ranges', 'bytes');
            $response->headers->set('Cache-Control', 'private, max-age=1800');
            return $response;
        }

        $publicRoot = realpath(public_path());
        $publicCandidate = realpath(public_path(ltrim($mediaUrl, '/')));
        if ($publicRoot && $publicCandidate && str_starts_with($publicCandidate, $publicRoot . DIRECTORY_SEPARATOR) && is_file($publicCandidate)) {
            $response = new BinaryFileResponse($publicCandidate);
            $response->headers->set('Content-Type', $mime);
            $response->headers->set('Accept-Ranges', 'bytes');
            $response->headers->set('Cache-Control', 'private, max-age=1800');
            return $response;
        }

        // Only allow well-formed http/https external CDN streams
        $scheme = strtolower((string) parse_url($mediaUrl, PHP_URL_SCHEME));
        if (! filter_var($mediaUrl, FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true)) {
            return response()->json(['success' => false, 'message' => 'Invalid external media stream'], 404);
        }

        return redirect()->away($mediaUrl);
    }
}
