<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PushNotification;
use App\Models\SupportRequest;
use App\Models\UserDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeviceNotificationController extends Controller
{
    /**
     * Register or update mobile device token
     */
    public function registerDevice(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'device_id' => 'required|string',
            'device_name' => 'nullable|string',
            'device_type' => 'required|in:android,ios,web',
            'push_token' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $user = $request->user();

        $device = $user->devices()->updateOrCreate(
            ['device_id' => $request->input('device_id')],
            [
                'device_name' => $request->input('device_name'),
                'device_type' => $request->input('device_type'),
                'push_token' => $request->input('push_token'),
                'ip_address' => $request->ip(),
                'last_active_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Device registered successfully',
            'data' => $device,
        ]);
    }

    /**
     * Remove device
     */
    public function deleteDevice(Request $request, int $id): JsonResponse
    {
        $request->user()->devices()->where('id', $id)->delete();

        return response()->json(['success' => true, 'message' => 'Device unregistered']);
    }

    /**
     * List user notifications
     */
    public function notifications(Request $request): JsonResponse
    {
        $user = $request->user();

        $notifications = PushNotification::where(function ($q) use ($user) {
            $q->where('target_type', 'all')
              ->orWhere(fn($sub) => $sub->where('target_type', 'individual')->where('target_user_id', $user->id));
        })
        ->where('status', 'sent')
        ->latest('sent_at')
        ->paginate(20);

        return response()->json(['success' => true, 'data' => $notifications]);
    }

    /**
     * Submit Support Request
     */
    public function submitSupport(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'subject' => 'required|string|max:200',
            'message' => 'required|string',
            'email' => 'nullable|email',
            'phone' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $user = $request->user();

        $support = SupportRequest::create([
            'user_id' => $user?->id,
            'name' => $user?->name ?? 'Guest User',
            'email' => $request->input('email', $user?->email),
            'phone' => $request->input('phone', $user?->phone),
            'subject' => $request->input('subject'),
            'message' => $request->input('message'),
            'status' => 'open',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Support request submitted successfully. Our team will contact you soon.',
            'data' => $support,
        ]);
    }
}
