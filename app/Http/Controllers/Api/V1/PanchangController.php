<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Panchang\PanchangService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PanchangController extends Controller
{
    public function __construct(
        private readonly PanchangService $panchangService
    ) {}

    /**
     * GET /api/v1/panchang
     */
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'date' => 'nullable|date_format:Y-m-d',
            'lat'  => 'nullable|numeric|between:-90,90',
            'lng'  => 'nullable|numeric|between:-180,180',
            'tz'   => 'nullable|timezone',
            'lang' => 'nullable|in:en,hi,gu',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $tz = (string) $request->input('tz', 'Asia/Kolkata');
        $date = (string) $request->input('date', now($tz)->format('Y-m-d'));
        $lat = (float) $request->input('lat', 23.0225);
        $lng = (float) $request->input('lng', 72.5714);
        $lang = (string) $request->input('lang', 'en');

        return response()->json([
            'success' => true,
            'data'    => $this->panchangService->getPanchang($date, $lat, $lng, $tz, $lang),
        ]);
    }

    /**
     * GET /api/v1/panchang/today
     */
    public function today(Request $request): JsonResponse
    {
        $tz = (string) $request->input('tz', 'Asia/Kolkata');
        $date = now($tz)->format('Y-m-d');
        $lat = (float) $request->input('lat', 23.0225);
        $lng = (float) $request->input('lng', 72.5714);
        $lang = (string) $request->input('lang', 'en');

        return response()->json([
            'success' => true,
            'data'    => $this->panchangService->getTodaySummary($date, $lat, $lng, $tz, $lang),
        ]);
    }
}
