<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AudioTrack;
use App\Models\Episode;
use App\Models\Favorite;
use App\Models\PlaybackHistory;
use App\Models\PlaybackProgress;
use App\Services\Security\CryptoService;
use App\Services\Subscription\EntitlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PlaybackController extends Controller
{
    public function __construct(
        protected EntitlementService $entitlementService,
        protected CryptoService $cryptoService
    ) {
    }

    protected function sanitizeProgressEpisode(?Episode $ep, $user): void
    {
        if (! $ep) {
            return;
        }
        $locked = (bool) $ep->is_premium && ! $this->entitlementService->canAccessEpisode($user, $ep);
        $ep->setAttribute('is_locked', $locked);
        if ($locked) {
            $ep->setAttribute('video_url', null);
        } elseif ($ep->is_premium) {
            $ep->setAttribute('video_url', $this->cryptoService->generateSignedStreamUrl('episode', $ep->id, $user?->id, 30));
        }
    }

    protected function sanitizeProgressAudio(?AudioTrack $track, $user): void
    {
        if (! $track) {
            return;
        }
        $locked = (bool) $track->is_premium && ! $this->entitlementService->canAccessAudio($user, $track);
        $track->setAttribute('is_locked', $locked);
        if ($locked) {
            $track->setAttribute('audio_url', null);
        } elseif ($track->is_premium) {
            $track->setAttribute('audio_url', $this->cryptoService->generateSignedStreamUrl('audio', $track->id, $user?->id, 30));
        }
    }

    /**
     * Save playback progress
     */
    public function saveProgress(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'media_type' => 'required|in:episode,audio',
            'media_id' => 'required|integer',
            'position_seconds' => 'required|integer|min:0',
            'total_seconds' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $mediaType = $request->input('media_type');
        $mediaId = (int) $request->input('media_id');

        if ($mediaType === 'episode') {
            $episode = Episode::where('status', 'published')->findOrFail($mediaId);
            if ($episode->is_premium && ! $this->entitlementService->canAccessEpisode($user, $episode)) {
                return response()->json([
                    'success' => false,
                    'message' => 'VIP membership required to access this episode.',
                    'error_code' => 'PREMIUM_REQUIRED',
                ], 403);
            }
        } else {
            $track = AudioTrack::where('status', 'published')->findOrFail($mediaId);
            if ($track->is_premium && ! $this->entitlementService->canAccessAudio($user, $track)) {
                return response()->json([
                    'success' => false,
                    'message' => 'VIP membership required to access this audio track.',
                    'error_code' => 'PREMIUM_REQUIRED',
                ], 403);
            }
        }

        $position = (int) $request->input('position_seconds');
        $total = (int) $request->input('total_seconds');
        $isCompleted = ($total > 0 && ($position / $total) >= 0.92);

        $progress = PlaybackProgress::updateOrCreate(
            ['user_id' => $user->id, 'media_type' => $mediaType, 'media_id' => $mediaId],
            [
                'position_seconds' => $position,
                'total_seconds' => $total,
                'is_completed' => $isCompleted,
            ]
        );

        // Record history event
        PlaybackHistory::create([
            'user_id' => $user->id,
            'media_type' => $mediaType,
            'media_id' => $mediaId,
            'device_info' => $request->userAgent(),
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $progress,
        ]);
    }

    /**
     * Continue Watching (In-progress video episodes)
     */
    public function continueWatching(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = $user->playbackProgress()
            ->where('media_type', 'episode')
            ->where('is_completed', false)
            ->with(['episode.series'])
            ->latest('updated_at')
            ->paginate(10);

        $items->getCollection()->each(fn ($item) => $this->sanitizeProgressEpisode($item->episode, $user));

        return response()->json(['success' => true, 'data' => $items]);
    }

    /**
     * Continue Listening (In-progress audio)
     */
    public function continueListening(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = $user->playbackProgress()
            ->where('media_type', 'audio')
            ->where('is_completed', false)
            ->with(['audioTrack.album'])
            ->latest('updated_at')
            ->paginate(10);

        $items->getCollection()->each(fn ($item) => $this->sanitizeProgressAudio($item->audioTrack, $user));

        return response()->json(['success' => true, 'data' => $items]);
    }

    /**
     * User Playback History
     */
    public function history(Request $request): JsonResponse
    {
        $history = $request->user()->playbackHistory()
            ->latest()
            ->paginate(20);

        return response()->json(['success' => true, 'data' => $history]);
    }

    /**
     * List user favorites
     */
    public function favorites(Request $request): JsonResponse
    {
        $user = $request->user();
        $favorites = $user->favorites()->with('favoritable')->latest()->paginate(20);

        $favorites->getCollection()->each(function ($fav) use ($user) {
            if ($fav->favoritable instanceof Episode) {
                $this->sanitizeProgressEpisode($fav->favoritable, $user);
            } elseif ($fav->favoritable instanceof AudioTrack) {
                $this->sanitizeProgressAudio($fav->favoritable, $user);
            }
        });

        return response()->json(['success' => true, 'data' => $favorites]);
    }

    /**
     * Toggle favorite
     */
    public function toggleFavorite(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'favoritable_type' => 'required|in:series,episode,audio_track,audio_album',
            'favoritable_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $type = $request->input('favoritable_type');
        $id = $request->input('favoritable_id');

        $existing = Favorite::where('user_id', $user->id)
            ->where('favoritable_type', $type)
            ->where('favoritable_id', $id)
            ->first();

        if ($existing) {
            $existing->delete();
            return response()->json(['success' => true, 'is_favorite' => false, 'message' => 'Removed from favorites']);
        }

        Favorite::create([
            'user_id' => $user->id,
            'favoritable_type' => $type,
            'favoritable_id' => $id,
        ]);

        return response()->json(['success' => true, 'is_favorite' => true, 'message' => 'Added to favorites']);
    }
}
