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
        $user = $request->user();
        $mediaType = $request->route('type') ?? $request->input('media_type');
        $mediaId = $request->route('id') ?? $request->input('media_id');

        if ($mediaType === 'episode') {
            $episode = Episode::find($mediaId);
            if ($episode && $episode->is_premium) {
                if (!$user || !$this->entitlementService->canAccessEpisode($user, $episode)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'This devotional video requires an active premium subscription.',
                        'error_code' => 'PREMIUM_REQUIRED',
                    ], 403);
                }
            }
        } elseif ($mediaType === 'audio') {
            $audio = AudioTrack::find($mediaId);
            if ($audio && $audio->is_premium) {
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
