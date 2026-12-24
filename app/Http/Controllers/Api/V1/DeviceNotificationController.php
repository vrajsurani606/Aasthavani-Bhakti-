<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\PushNotification;
use App\Models\SupportRequest;
use App\Models\UserDevice;
use App\Services\Subscription\EntitlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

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
        $deviceId = trim((string) $request->input('device_id'));

        if (! $user->isStaff() && ! $user->devices()->where('device_id', $deviceId)->exists()) {
            $sub = app(EntitlementService::class)->getActiveSubscription($user);
            $maxDevices = max(1, (int) ($sub?->plan?->max_devices ?? 4));
            if ($user->devices()->count() >= $maxDevices) {
                return response()->json([
                    'success' => false,
                    'message' => "Maximum device limit ({$maxDevices}) reached. Remove an old device first.",
                    'error_code' => 'DEVICE_LIMIT_EXCEEDED',
                ], 403);
            }
        }

        $device = $user->devices()->updateOrCreate(
            ['device_id' => $deviceId],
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
     * Get Support Contact Details (and user's tickets if authenticated)
     */
    public function supportInfo(Request $request): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();

        $supportEmail = AppSetting::get('support_email') ?: AppSetting::get('contact_email');
        $supportPhone = AppSetting::get('support_phone');
        $supportHours = AppSetting::get('support_hours');
        $contactEmail = AppSetting::get('contact_email') ?: $supportEmail;
        $contactUs = AppSetting::get('contact_us');
        $grievanceRedressal = AppSetting::get('grievance_redressal');

        $data = [
            'app_name' => AppSetting::get('app_name') ?: config('app.name', 'Aasthavani'),
            'support_phone' => $supportPhone,
            'support_email' => $supportEmail,
            'contact_email' => $contactEmail,
            'support_hours' => $supportHours,
            'contact_us' => $contactUs,
            'grievance_redressal' => $grievanceRedressal,
        ];

        if ($user) {
            $data['tickets'] = SupportRequest::where('user_id', $user->id)
                ->latest('id')
                ->limit(20)
                ->get(['id', 'ticket_reference', 'subject', 'message', 'status', 'created_at']);
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Get App / Login Footer Text
     */
    public function footerInfo(): JsonResponse
    {
        $appName = AppSetting::get('platform_name') ?: (AppSetting::get('app_name') ?: config('app.name', 'Aasthavani'));
        $rawFooter = trim((string) (AppSetting::get('footer_text') ?? ''));

        if ($rawFooter === '') {
            $rawFooter = '© ' . date('Y') . ' ' . $appName;
        }

        $lines = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $rawFooter) ?: []),
            fn (string $line): bool => $line !== ''
        ));

        return response()->json([
            'success' => true,
            'data' => [
                'app_name' => $appName,
                'footer_text' => $rawFooter,
                'footer_lines' => $lines,
            ],
        ]);
    }

    /**
     * Submit Support Request
     */
    public function submitSupport(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string|max:120',
            'subject' => 'required|string|max:200',
            'message' => 'required|string|max:4000',
            'email' => 'nullable|email|max:150',
            'phone' => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $user = $request->user('sanctum') ?? $request->user();
        $ticketRef = 'SUP-' . strtoupper(Str::random(8));

        $support = SupportRequest::create([
            'ticket_reference' => $ticketRef,
            'user_id' => $user?->id,
            'name' => trim((string) ($request->input('name') ?: $user?->name ?: 'Guest User')),
            'email' => $request->input('email', $user?->email),
            'phone' => $request->input('phone', $user?->phone),
            'subject' => trim((string) $request->input('subject')),
            'message' => trim((string) $request->input('message')),
            'status' => 'open',
        ]);

        return response()->json([
            'success' => true,
            'message' => "Support request {$ticketRef} submitted successfully. Our team will respond within 24 hours.",
            'ticket_reference' => $ticketRef,
            'data' => $support,
        ]);
    }
}
