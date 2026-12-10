<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\PlaybackHistory;
use App\Models\PlaybackProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PlaybackController extends Controller
{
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
        $mediaId = $request->input('media_id');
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
        $items = $request->user()->playbackProgress()
            ->where('media_type', 'episode')
            ->where('is_completed', false)
            ->with(['episode.series'])
            ->latest('updated_at')
            ->paginate(10);

        return response()->json(['success' => true, 'data' => $items]);
    }

    /**
     * Continue Listening (In-progress audio)
     */
    public function continueListening(Request $request): JsonResponse
    {
        $items = $request->user()->playbackProgress()
            ->where('media_type', 'audio')
            ->where('is_completed', false)
            ->with(['audioTrack.album'])
            ->latest('updated_at')
            ->paginate(10);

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
        $favorites = $request->user()->favorites()->latest()->paginate(20);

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
