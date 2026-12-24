<?php

namespace App\Http\Middleware;

use App\Models\AudioTrack;
use App\Models\Episode;
use App\Services\Subscription\EntitlementService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceEntitlement
{
    protected EntitlementService $entitlementService;

    public function __construct(EntitlementService $entitlementService)
    {
        $this->entitlementService = $entitlementService;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('sanctum') ?? $request->user();
        if ($user && ! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Your account is currently suspended.',
                'error_code' => 'ACCOUNT_SUSPENDED',
            ], 403);
        }

        $mediaType = $request->route('type') ?? $request->input('media_type');
        $mediaId = $request->route('id') ?? $request->input('media_id');

        if ($mediaType === 'episode') {
            $episode = Episode::where('status', 'published')
                ->whereHas('series', fn ($q) => $q->where('status', 'published'))
                ->find($mediaId);
            if (! $episode) {
                return response()->json(['success' => false, 'message' => 'Episode not found.'], 404);
            }
            if ($episode->is_premium) {
                if (!$user || !$this->entitlementService->canAccessEpisode($user, $episode)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'This devotional video requires an active premium subscription.',
                        'error_code' => 'PREMIUM_REQUIRED',
                    ], 403);
                }
            }
        } elseif ($mediaType === 'audio') {
            $audio = AudioTrack::where('status', 'published')->find($mediaId);
            if (! $audio) {
                return response()->json(['success' => false, 'message' => 'Audio track not found.'], 404);
            }
            if ($audio->is_premium) {
                if (!$user || !$this->entitlementService->canAccessAudio($user, $audio)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'This devotional audio requires an active premium subscription.',
                        'error_code' => 'PREMIUM_REQUIRED',
                    ], 403);
                }
            }
        }

        return $next($request);
    }
}
