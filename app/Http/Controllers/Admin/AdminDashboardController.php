<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\AppSetting;
use App\Models\AudioAlbum;
use App\Models\AudioTrack;
use App\Models\Category;
use App\Models\Episode;
use App\Models\HomeSection;
use App\Models\PaymentTransaction;
use App\Models\Plan;
use App\Models\Series;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminDashboardController extends Controller
{
    /**
     * Dashboard Overview
     */
    public function index()
    {
        $metrics = [
            'total_users' => User::where('role', 'user')->count(),
            'active_subscribers' => Subscription::where('status', 'active')->where('ends_at', '>', now())->count(),
            'active_trials' => Subscription::where('status', 'trial')->where('ends_at', '>', now())->count(),
            'total_series' => Series::count(),
            'total_episodes' => Episode::count(),
            'total_audio' => AudioTrack::count(),
            'total_revenue' => PaymentTransaction::where('status', 'completed')->sum('amount'),
            'recent_users' => User::where('role', 'user')->latest()->limit(6)->get(),
            'recent_transactions' => PaymentTransaction::with(['user', 'plan'])->latest()->limit(6)->get(),
            'popular_videos' => Episode::with('series')->orderByDesc('views_count')->limit(5)->get(),
            'popular_audio' => AudioTrack::orderByDesc('plays_count')->limit(5)->get(),
        ];

        return view('admin.dashboard', compact('metrics'));
    }

    /**
     * User Management
     */
    public function users(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $s = '%' . $request->input('search') . '%';
            $query->where(fn($q) => $q->where('name', 'like', $s)->orWhere('phone', 'like', $s)->orWhere('email', 'like', $s));
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        $users = $query->with('activeSubscription.plan')->latest()->paginate(15);

        return view('admin.users', compact('users'));
    }

    public function toggleUserStatus(int $id)
    {
        $user = User::findOrFail($id);
        $user->is_active = !$user->is_active;
        $user->suspended_at = $user->is_active ? null : now();
        $user->save();

        AdminAuditLog::record('toggle_user_status', 'users', $user->id, ['is_active' => $user->is_active]);

        return back()->with('success', 'User account status updated.');
    }

    /**
     * Category Management
     */
    public function categories()
    {
        $categories = Category::withCount(['series', 'audioTracks'])->orderBy('display_order')->get();
        return view('admin.categories', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|unique:categories,slug',
            'description' => 'nullable|string',
            'thumbnail' => 'nullable|url',
        ]);

        $category = Category::create([
            'name' => $request->name,
            'slug' => $request->slug ? Str::slug($request->slug) : Str::slug($request->name),
            'description' => $request->description,
            'thumbnail' => $request->thumbnail ?: 'https://images.unsplash.com/photo-1609137144813-7d9921338f24?w=500&auto=format&fit=crop&q=80',
            'display_order' => (Category::max('display_order') ?? 0) + 1,
            'is_active' => true,
        ]);

        AdminAuditLog::record('create_category', 'categories', $category->id);

        return back()->with('success', 'Category created successfully.');
    }

    public function deleteCategory(int $id)
    {
        $cat = Category::findOrFail($id);
        if ($cat->series()->exists() || $cat->audioTracks()->exists()) {
            return back()->with('error', 'Cannot delete category that contains series or audio tracks. Reassign them first.');
        }

        $cat->delete();
        AdminAuditLog::record('delete_category', 'categories', $id);

        return back()->with('success', 'Category deleted successfully.');
    }

    public function updateCategory(Request $request, int $id)
    {
        $cat = Category::findOrFail($id);
        $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'thumbnail' => 'nullable|string',
        ]);

        $cat->update([
            'name' => $request->name,
            'description' => $request->description,
            'thumbnail' => $request->thumbnail ?: $cat->thumbnail,
        ]);

        AdminAuditLog::record('update_category', 'categories', $id);

        return back()->with('success', 'Category updated successfully.');
    }

    /**
     * Series & Video Management
     */
    public function series()
    {
        $series = Series::with(['category'])->withCount('episodes')->latest()->paginate(15);
        $categories = Category::where('is_active', true)->get();

        return view('admin.series', compact('series', 'categories'));
    }

    public function storeSeries(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'category_id' => 'required|exists:categories,id',
            'artist_narrator' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'thumbnail' => 'nullable|string',
            'banner' => 'nullable|string',
            'is_premium' => 'boolean',
        ]);

        $series = Series::create([
            'title' => $request->title,
            'slug' => Str::slug($request->title) . '-' . rand(100, 999),
            'category_id' => $request->category_id,
            'artist_narrator' => $request->artist_narrator,
            'description' => $request->description,
            'thumbnail' => $request->thumbnail ?: 'https://images.unsplash.com/photo-1519817650390-64a93db51149?w=600&auto=format&fit=crop&q=80',
            'banner' => $request->banner ?: 'https://images.unsplash.com/photo-1519817650390-64a93db51149?w=1400&auto=format&fit=crop&q=80',
            'is_premium' => $request->boolean('is_premium'),
            'status' => 'published',
            'is_featured' => $request->boolean('is_featured'),
            'published_at' => now(),
        ]);

        AdminAuditLog::record('create_series', 'series', $series->id);

        return back()->with('success', 'Series created successfully.');
    }

    public function updateSeries(Request $request, int $id)
    {
        $series = Series::findOrFail($id);
        $request->validate([
            'title' => 'required|string|max:200',
            'category_id' => 'required|exists:categories,id',
            'artist_narrator' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'thumbnail' => 'nullable|string',
            'banner' => 'nullable|string',
        ]);

        $series->update([
            'title' => $request->title,
            'category_id' => $request->category_id,
            'artist_narrator' => $request->artist_narrator,
            'description' => $request->description,
            'thumbnail' => $request->thumbnail ?: $series->thumbnail,
            'banner' => $request->banner ?: $series->banner,
            'is_premium' => $request->boolean('is_premium'),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        AdminAuditLog::record('update_series', 'series', $id);

        return back()->with('success', 'Series updated successfully.');
    }

    public function deleteSeries(int $id)
    {
        $series = Series::findOrFail($id);
        $series->episodes()->delete();
        $series->delete();

        AdminAuditLog::record('delete_series', 'series', $id);

        return back()->with('success', 'Series and episodes deleted successfully.');
    }

    public function episodes(Request $request, ?int $seriesId = null)
    {
        $query = Episode::with('series.category');
        if ($seriesId) {
            $query->where('series_id', $seriesId);
        }

        $episodes = $query->latest()->paginate(15);
        $allSeries = Series::orderBy('title')->get();

        return view('admin.episodes', compact('episodes', 'allSeries', 'seriesId'));
    }

    public function storeEpisode(Request $request)
    {
        $request->validate([
            'series_id' => 'required|exists:series,id',
            'title' => 'required|string|max:200',
            'video_url' => 'required|string',
            'episode_number' => 'required|integer',
            'duration_seconds' => 'required|integer',
            'thumbnail' => 'nullable|string',
            'is_premium' => 'boolean',
        ]);

        $series = Series::findOrFail($request->series_id);

        $episode = Episode::create([
            'series_id' => $series->id,
            'episode_number' => $request->episode_number,
            'title' => $request->title,
            'slug' => Str::slug($request->title) . '-' . rand(100, 999),
            'description' => $request->description,
            'thumbnail' => $request->thumbnail ?: $series->thumbnail,
            'video_url' => $request->video_url,
            'video_source_type' => 'external',
            'duration_seconds' => $request->duration_seconds,
            'is_premium' => $request->boolean('is_premium'),
            'status' => 'published',
            'display_order' => $request->episode_number,
        ]);

        $series->increment('total_episodes');
        AdminAuditLog::record('create_episode', 'episodes', $episode->id);

        return back()->with('success', 'Episode added successfully.');
    }

    public function updateEpisode(Request $request, int $id)
    {
        $ep = Episode::findOrFail($id);
        $request->validate([
            'series_id' => 'required|exists:series,id',
            'title' => 'required|string|max:200',
            'video_url' => 'required|string',
            'episode_number' => 'required|integer',
            'duration_seconds' => 'required|integer',
        ]);

        $ep->update([
            'series_id' => $request->series_id,
            'episode_number' => $request->episode_number,
            'title' => $request->title,
            'description' => $request->description,
            'thumbnail' => $request->thumbnail ?: $ep->thumbnail,
            'video_url' => $request->video_url,
            'duration_seconds' => $request->duration_seconds,
            'is_premium' => $request->boolean('is_premium'),
        ]);

        AdminAuditLog::record('update_episode', 'episodes', $id);

        return back()->with('success', 'Episode updated successfully.');
    }

    public function deleteEpisode(int $id)
    {
        $ep = Episode::findOrFail($id);
        $series = $ep->series;
        $ep->delete();
        if ($series && $series->total_episodes > 0) {
            $series->decrement('total_episodes');
        }

        AdminAuditLog::record('delete_episode', 'episodes', $id);
        return back()->with('success', 'Episode deleted.');
    }

    /**
     * Audio Management
     */
    public function audio()
    {
        $tracks = AudioTrack::with(['album', 'category'])->latest()->paginate(15);
        $categories = Category::where('is_active', true)->get();
        $albums = AudioAlbum::all();

        return view('admin.audio', compact('tracks', 'categories', 'albums'));
    }

    public function storeAudio(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'audio_url' => 'required|string',
            'category_id' => 'nullable|exists:categories,id',
            'album_id' => 'nullable|exists:audio_albums,id',
            'artist_narrator' => 'nullable|string',
            'duration_seconds' => 'required|integer',
            'is_premium' => 'boolean',
        ]);

        $track = AudioTrack::create([
            'title' => $request->title,
            'slug' => Str::slug($request->title) . '-' . rand(100, 999),
            'audio_url' => $request->audio_url,
            'thumbnail' => $request->thumbnail ?: 'https://images.unsplash.com/photo-1544717302-de2939b7ef71?w=500&auto=format&fit=crop&q=80',
            'category_id' => $request->category_id,
            'album_id' => $request->album_id,
            'artist_narrator' => $request->artist_narrator,
            'duration_seconds' => $request->duration_seconds,
            'lyrics' => $request->lyrics,
            'is_premium' => $request->boolean('is_premium'),
            'status' => 'published',
            'display_order' => (AudioTrack::max('display_order') ?? 0) + 1,
        ]);

        AdminAuditLog::record('create_audio_track', 'audio_tracks', $track->id);

        return back()->with('success', 'Devotional audio track added.');
    }

    public function deleteAudio(int $id)
    {
        $track = AudioTrack::findOrFail($id);
        $track->delete();
        AdminAuditLog::record('delete_audio_track', 'audio_tracks', $id);

        return back()->with('success', 'Audio track deleted.');
    }

    public function updateAudio(Request $request, int $id)
    {
        $track = AudioTrack::findOrFail($id);
        $request->validate([
            'title' => 'required|string|max:200',
            'audio_url' => 'required|string',
            'duration_seconds' => 'required|integer',
        ]);

        $track->update([
            'title' => $request->title,
            'audio_url' => $request->audio_url,
            'thumbnail' => $request->thumbnail ?: $track->thumbnail,
            'category_id' => $request->category_id,
            'album_id' => $request->album_id,
            'artist_narrator' => $request->artist_narrator,
            'duration_seconds' => $request->duration_seconds,
            'lyrics' => $request->lyrics,
            'is_premium' => $request->boolean('is_premium'),
        ]);

        AdminAuditLog::record('update_audio_track', 'audio_tracks', $id);

        return back()->with('success', 'Audio track updated successfully.');
    }

    /**
     * Plans, Subscriptions & Payments
     */
    public function plans()
    {
        $plans = Plan::withCount('subscriptions')->orderBy('display_order')->get();
        return view('admin.plans', compact('plans'));
    }

    public function storePlan(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'duration_days' => 'required|integer|min:1',
            'trial_duration_days' => 'required|integer|min:0',
        ]);

        $plan = Plan::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'price' => $request->price,
            'trial_price' => $request->input('trial_price', 5),
            'currency' => 'INR',
            'billing_interval' => $request->price == 0 ? 'trial' : 'monthly',
            'duration_days' => $request->duration_days,
            'trial_duration_days' => $request->trial_duration_days,
            'has_audio_access' => true,
            'has_video_access' => true,
            'has_download' => $request->boolean('has_download'),
            'max_devices' => $request->input('max_devices', 2),
            'badge' => $request->badge,
            'is_active' => true,
            'display_order' => (Plan::max('display_order') ?? 0) + 1,
        ]);

        AdminAuditLog::record('create_plan', 'plans', $plan->id);

        return back()->with('success', 'Plan created successfully.');
    }

    public function updatePlan(Request $request, int $id)
    {
        $plan = Plan::findOrFail($id);
        $request->validate([
            'name' => 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'duration_days' => 'required|integer|min:1',
        ]);

        $plan->update([
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'trial_price' => $request->input('trial_price', $plan->trial_price),
            'duration_days' => $request->duration_days,
            'trial_duration_days' => $request->input('trial_duration_days', $plan->trial_duration_days),
            'has_download' => $request->boolean('has_download'),
            'max_devices' => $request->input('max_devices', 4),
            'badge' => $request->badge,
        ]);

        AdminAuditLog::record('update_plan', 'plans', $id);

        return back()->with('success', 'Plan updated successfully.');
    }

    public function deletePlan(int $id)
    {
        $plan = Plan::findOrFail($id);
        if ($plan->subscriptions()->exists()) {
            return back()->with('error', 'Cannot delete plan with active devotee subscriptions.');
        }

        $plan->delete();
        AdminAuditLog::record('delete_plan', 'plans', $id);

        return back()->with('success', 'Plan deleted successfully.');
    }

    public function subscriptions()
    {
        $subscriptions = Subscription::with(['user', 'plan'])->latest()->paginate(20);
        return view('admin.subscriptions', compact('subscriptions'));
    }

    public function payments(Request $request)
    {
        $tab = (string) $request->query('tab', 'all');
        $query = PaymentTransaction::with(['user', 'plan'])->latest();

        if ($tab === 'leads') {
            $query->where('status', 'failed');
        }

        $payments = $query->paginate(20)->withQueryString();
        $leadCount = PaymentTransaction::where('status', 'failed')->count();
        $webhooks = \App\Models\PaymentWebhook::latest()->take(25)->get();

        return view('admin.payments', compact('payments', 'webhooks', 'tab', 'leadCount'));
    }

    public function togglePaymentFollowUp(int $id)
    {
        $tx = PaymentTransaction::findOrFail($id);
        $meta = is_array($tx->metadata) ? $tx->metadata : [];
        $meta['is_lead'] = true;
        $meta['follow_up'] = ! (bool) ($meta['follow_up'] ?? false);
        $meta['followed_up_at'] = $meta['follow_up'] ? now()->toIso8601String() : null;
        $tx->update(['metadata' => $meta]);

        AdminAuditLog::record('toggle_payment_follow_up', 'payment_transactions', $tx->id);

        return back()->with('success', 'લીડ ફોલો-અપ સ્ટેટસ અપડેટ થયું.');
    }

    public function webhooks()
    {
        $webhooks = \App\Models\PaymentWebhook::latest()->paginate(25);
        $notifications = \App\Models\NotificationLog::latest()->take(25)->get();

        return view('admin.webhooks', compact('webhooks', 'notifications'));
    }

    public function simulateWebhook(Request $request, \App\Services\Payment\RazorpayService $razorpayService)
    {
        $data = $request->validate([
            'event' => ['required', 'in:order.completed,subscription.setup.order.completed,order.failed'],
            'phone' => ['required', 'string', 'min:8', 'max:20'],
            'name' => ['nullable', 'string', 'max:100'],
        ]);

        $plan = Plan::where('is_active', true)->orderBy('display_order')->first();
        $amounts = $plan ? $razorpayService->resolvePlanAmounts($plan) : ['setup_amount' => 5, 'recurring_amount' => 599];
        $amountPaise = $data['event'] === 'order.completed'
            ? (int) round($amounts['recurring_amount'] * 100)
            : (int) round($amounts['setup_amount'] * 100);

        $orderId = 'SIM_' . strtoupper(\Illuminate\Support\Str::random(10));
        $subId = 'SUBSIM_' . strtoupper(\Illuminate\Support\Str::random(10));

        $payload = json_encode([
            'event' => $data['event'],
            'payload' => [
                'merchantOrderId' => $orderId,
                'merchantSubscriptionId' => $data['event'] === 'subscription.setup.order.completed' ? $subId : null,
                'orderId' => 'OMO_' . $orderId,
                'amount' => $amountPaise,
                'state' => $data['event'] === 'order.failed' ? 'FAILED' : 'COMPLETED',
                'errorMessage' => $data['event'] === 'order.failed' ? 'Simulated user abandoned checkout' : null,
                'metaInfo' => [
                    'udf2' => $data['name'] ?: 'Simulator Devotee',
                    'udf3' => $data['phone'],
                    'udf4' => (string) ($plan?->id ?? ''),
                ],
            ],
        ]);

        $username = (string) (AppSetting::get('phonepe_webhook_username') ?: config('services.phonepe.webhook_username', ''));
        $password = (string) (AppSetting::get('phonepe_webhook_password') ?: config('services.phonepe.webhook_password', ''));
        $authHeader = ($username !== '' || $password !== '') ? hash('sha256', "{$username}:{$password}") : '';

        $result = $razorpayService->handleWebhookRequest($payload, ['authorization' => $authHeader]);
        AdminAuditLog::record('simulate_webhook', 'payment_webhooks', null, ['event' => $data['event'], 'order_id' => $orderId, 'result' => $result]);

        return back()->with('success', "Webhook ({$data['event']}) સિમ્યુલેટ થયું: Order {$orderId} (" . ($result['process_note'] ?? $result['message'] ?? 'handled') . ')');
    }

    /**
     * Settings & Audit Logs
     */
    public function settings()
    {
        $settings = AppSetting::all()->pluck('value', 'key');
        return view('admin.settings', compact('settings'));
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'whatsapp_gateway_mode' => ['nullable', 'in:sandbox,live'],
            'whatsapp_provider' => ['nullable', 'in:auto,brandbaba,meta_cloud'],
            'whatsapp_template_name' => ['nullable', 'string', 'max:128'],
            'whatsapp_language' => ['nullable', 'string', 'max:16'],
            'brandbaba_api_token' => ['nullable', 'string', 'max:500'],
            'whatsapp_phone_number_id' => ['nullable', 'string', 'max:100'],
            'whatsapp_access_token' => ['nullable', 'string', 'max:500'],
            'sms_gateway_mode' => ['nullable', 'in:sandbox,live'],
            'sms_gateway_provider' => ['nullable', 'in:fast2sms,msg91,custom,local'],
            'fast2sms_api_key' => ['nullable', 'string', 'max:250'],
            'phonepe_env' => ['nullable', 'in:sandbox,production'],
            'phonepe_webhook_username' => ['nullable', 'string', 'max:150'],
            'phonepe_webhook_password' => ['nullable', 'string', 'max:250'],
        ]);

        AppSetting::set('whatsapp_enabled', $request->boolean('whatsapp_enabled') ? '1' : '0', 'whatsapp');
        AppSetting::set('seo_allow_ai_bots', $request->boolean('seo_allow_ai_bots') ? '1' : '0', 'seo');

        foreach ($request->except(['_token', 'whatsapp_enabled', 'seo_allow_ai_bots']) as $key => $val) {
            $cleanValue = is_string($val) ? trim($val) : $val;

            if ($key === 'whatsapp_template_name' && ($cleanValue === null || $cleanValue === '')) {
                $cleanValue = 'bhakti_vip_order_confirmed';
            }
            if ($key === 'whatsapp_language' && ($cleanValue === null || $cleanValue === '')) {
                $cleanValue = 'en';
            }

            $group = (str_starts_with($key, 'whatsapp_') || str_starts_with($key, 'brandbaba_'))
                ? 'whatsapp'
                : (str_starts_with($key, 'sms_') || str_starts_with($key, 'fast2sms_')
                    ? 'sms'
                    : (str_starts_with($key, 'seo_')
                        ? 'seo'
                        : ((str_starts_with($key, 'razorpay_') || str_starts_with($key, 'phonepe_')) ? 'payment' : 'general')));

            AppSetting::set($key, $cleanValue, $group);

            if ($key === 'whatsapp_template_name') {
                AppSetting::set('whatsapp_plan_template_name', $cleanValue, 'whatsapp');
            }

            // Sync with CMS Pages table for API & Web dynamic consistency
            if ($key === 'about_us') {
                \App\Models\CmsPage::updateOrCreate(['slug' => 'about-us'], ['title' => 'About Us', 'content' => $val ?? '', 'is_published' => true]);
            }
            if ($key === 'privacy_policy') {
                \App\Models\CmsPage::updateOrCreate(['slug' => 'privacy-policy'], ['title' => 'Privacy Policy', 'content' => $val ?? '', 'is_published' => true]);
            }
            if ($key === 'terms_conditions') {
                \App\Models\CmsPage::updateOrCreate(['slug' => 'terms-conditions'], ['title' => 'Terms of Service', 'content' => $val ?? '', 'is_published' => true]);
            }
            if ($key === 'refund_policy') {
                \App\Models\CmsPage::updateOrCreate(['slug' => 'refund-policy'], ['title' => 'Refund Policy', 'content' => $val ?? '', 'is_published' => true]);
            }
        }

        AdminAuditLog::record('update_settings', 'app_settings', null);

        return back()->with('success', 'પ્લેટફોર્મ સેટિંગ્સ, Webhook અને WhatsApp/SMS ટેમ્પલેટ સેટિંગ્સ સફળતાપૂર્વક અપડેટ થયા.');
    }

    public function testWhatsApp(Request $request, \App\Services\Notification\WhatsAppService $whatsAppService)
    {
        $validated = $request->validate([
            'test_whatsapp_phone' => ['required', 'string', 'min:8', 'max:20'],
        ]);

        $result = $whatsAppService->sendTestTemplate($validated['test_whatsapp_phone']);
        AdminAuditLog::record('test_whatsapp_template', 'app_settings', null, $result);

        if (($result['status'] ?? '') === 'sent') {
            return back()->with('success', "WhatsApp ટેમ્પલેટ '{$result['template_name']}' {$result['to']} પર સફળતાપૂર્વક મોકલાયું.");
        }

        if (($result['status'] ?? '') === 'logged') {
            return back()->with('success', "WhatsApp ટેમ્પલેટ '{$result['template_name']}' લોગ/Sandbox મોડમાં ચકાસાયું ({$result['to']}).");
        }

        return back()->with('error', 'WhatsApp ટેમ્પલેટ મોકલવામાં સમસ્યા: ' . ($result['error'] ?? $result['reason'] ?? 'Unknown error'));
    }

    public function testSms(Request $request, \App\Services\Notification\SmsService $smsService)
    {
        $validated = $request->validate([
            'test_sms_phone' => ['required', 'string', 'min:8', 'max:20'],
        ]);

        $result = $smsService->sendCustomSms(
            $validated['test_sms_phone'],
            'Your Aasthavani Admin SMS diagnostic test succeeded.'
        );
        AdminAuditLog::record('test_sms', 'app_settings', null, $result);

        if (in_array($result['status'] ?? '', ['sent', 'logged'], true)) {
            return back()->with('success', "SMS ટેસ્ટ ({$result['mode']} મોડ) {$result['to']} પર સફળતાપૂર્વક નોંધાયો.");
        }

        return back()->with('error', 'SMS ટેસ્ટ નિષ્ફળ: ' . ($result['error'] ?? $result['reason'] ?? 'Unknown error'));
    }

    public function auditLogs()
    {
        $logs = AdminAuditLog::with('admin')->latest()->paginate(25);
        return view('admin.audit_logs', compact('logs'));
    }
}
