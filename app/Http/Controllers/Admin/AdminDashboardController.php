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
use App\Models\SupportRequest;
use App\Models\User;
use App\Services\Payment\RazorpayService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminDashboardController extends Controller
{
    /**
     * Dashboard Overview
     */
    public function index()
    {
        $role = auth()->user()?->role ?? 'user';
        $canSeeFinance = in_array($role, ['super_admin', 'finance'], true);
        $canSeePii = in_array($role, ['super_admin', 'support'], true);

        $netRevenue = $canSeeFinance
            ? (float) (PaymentTransaction::where('status', 'completed')
                ->where('transaction_reference', 'not like', 'SIM_%')
                ->selectRaw('COALESCE(SUM(amount - COALESCE(refunded_amount, 0)), 0) as net')
                ->value('net') ?? 0)
            : 0.0;

        // Real 14-day time-series for Dashboard Charts
        $days = collect(range(13, 0))->map(fn ($offset) => now()->subDays($offset)->startOfDay());
        $startDate = $days->first();

        $dailyUsers = $canSeePii
            ? User::where('role', 'user')
                ->where('created_at', '>=', $startDate)
                ->selectRaw('DATE(created_at) as d, COUNT(*) as cnt')
                ->groupBy('d')
                ->pluck('cnt', 'd')
            : collect();

        $dailyRevenue = $canSeeFinance
            ? PaymentTransaction::where('status', 'completed')
                ->where('transaction_reference', 'not like', 'SIM_%')
                ->where('created_at', '>=', $startDate)
                ->selectRaw('DATE(created_at) as d, COALESCE(SUM(amount - COALESCE(refunded_amount, 0)), 0) as total')
                ->groupBy('d')
                ->pluck('total', 'd')
            : collect();

        $popularAudio = AudioTrack::orderByDesc('plays_count')->limit(5)->get();
        $popularVideos = Episode::with('series')->orderByDesc('views_count')->limit(5)->get();

        $charts = [
            'labels' => $days->map(fn ($d) => $d->format('d M'))->values(),
            'users_series' => $days->map(fn ($d) => (int) ($dailyUsers[$d->format('Y-m-d')] ?? 0))->values(),
            'revenue_series' => $days->map(fn ($d) => round((float) ($dailyRevenue[$d->format('Y-m-d')] ?? 0), 2))->values(),
            'sub_status' => $canSeeFinance ? [
                'active' => Subscription::where('status', 'active')->where('ends_at', '>', now())->count(),
                'trial' => Subscription::where('status', 'trial')->where('ends_at', '>', now())->count(),
                'cancelled' => Subscription::where('status', 'cancelled')->count(),
                'expired' => Subscription::where('status', 'expired')->count(),
            ] : ['active' => 0, 'trial' => 0, 'cancelled' => 0, 'expired' => 0],
            'top_audio_labels' => $popularAudio->map(fn ($a) => Str::limit($a->title, 20))->values(),
            'top_audio_plays' => $popularAudio->map(fn ($a) => (int) $a->plays_count)->values(),
        ];

        $metrics = [
            'total_users' => User::where('role', 'user')->count(),
            'active_subscribers' => Subscription::whereIn('status', ['active', 'cancelled'])->where('ends_at', '>', now())->distinct('user_id')->count('user_id'),
            'active_trials' => Subscription::where('status', 'trial')->where('ends_at', '>', now())->distinct('user_id')->count('user_id'),
            'total_series' => Series::count(),
            'total_episodes' => Episode::count(),
            'total_audio' => AudioTrack::count(),
            'total_media' => \App\Models\MediaAsset::count(),
            'open_tickets' => SupportRequest::whereIn('status', ['open', 'in_progress'])->count(),
            'live_streams_active' => \App\Models\LiveStream::where('is_live', true)->whereNotNull('stream_url')->count(),
            'feedback_avg' => round((float) (\App\Models\AppFeedback::avg('rating') ?? 0), 1),
            'feedback_count' => \App\Models\AppFeedback::count(),
            'total_revenue' => $netRevenue,
            'recent_users' => $canSeePii ? User::where('role', 'user')->latest()->limit(6)->get() : collect(),
            'recent_transactions' => $canSeeFinance ? PaymentTransaction::with(['user', 'plan'])->latest()->limit(6)->get() : collect(),
            'recent_subscriptions' => $canSeeFinance ? Subscription::with(['user', 'plan'])->latest()->limit(6)->get() : collect(),
            'recent_logs' => $role === 'super_admin' ? AdminAuditLog::with('admin')->latest()->limit(6)->get() : collect(),
            'popular_videos' => $popularVideos,
            'popular_audio' => $popularAudio,
        ];

        return view('admin.dashboard', compact('metrics', 'charts', 'canSeeFinance', 'canSeePii'));
    }

    /**
     * User Management
     */
    public function users(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim((string) $request->input('search')));
            $s = '%' . $term . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $s)->orWhere('phone', 'like', $s)->orWhere('email', 'like', $s));
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->input('status') === 'active') {
            $query->where('is_active', true);
        } elseif ($request->input('status') === 'suspended') {
            $query->where('is_active', false);
        }

        if ($request->input('plan') === 'vip') {
            $query->whereHas('activeSubscription');
        } elseif ($request->input('plan') === 'free') {
            $query->whereDoesntHave('activeSubscription');
        }

        $users = $query->with('activeSubscription.plan')->latest()->paginate(15)->withQueryString();

        $userStats = [
            'total'     => User::count(),
            'vip'       => User::whereHas('activeSubscription')->count(),
            'suspended' => User::where('is_active', false)->count(),
            'staff'     => User::whereIn('role', ['super_admin', 'content_manager', 'support', 'finance'])->count(),
        ];

        return view('admin.users', compact('users', 'userStats'));
    }

    /**
     * User Detail View (Profile, Active Plan, Subscription History, Devices, Payments)
     */
    public function showUser(int $id)
    {
        $user = User::with([
            'activeSubscription.plan',
            'subscriptions' => fn ($q) => $q->with('plan')->latest('id'),
            'paymentTransactions' => fn ($q) => $q->with('plan')->latest('id')->limit(15),
            'devices' => fn ($q) => $q->latest('last_active_at'),
            'supportRequests' => fn ($q) => $q->latest('id')->limit(10),
        ])->findOrFail($id);

        $plans = Plan::orderBy('price')->get();

        $auditLogs = AdminAuditLog::with('admin')
            ->where('target_type', 'users')
            ->where('target_id', $user->id)
            ->orWhere(function ($q) use ($user) {
                $subIds = $user->subscriptions->pluck('id');
                if ($subIds->isNotEmpty()) {
                    $q->where('target_type', 'subscriptions')->whereIn('target_id', $subIds);
                } else {
                    $q->whereRaw('1 = 0');
                }
            })
            ->latest('id')
            ->limit(10)
            ->get();

        return view('admin.user_show', compact('user', 'plans', 'auditLogs'));
    }

    /**
     * Manually Assign / Change Subscription Plan for a User from Admin User View
     */
    public function assignUserPlan(Request $request, int $id)
    {
        $validated = $request->validate([
            'plan_id'       => 'required|exists:plans,id',
            'status'        => 'required|in:active,trial',
            'duration_days' => 'nullable|integer|min:1|max:3650',
            'notes'         => 'nullable|string|max:500',
        ]);

        $user = User::findOrFail($id);
        $plan = Plan::findOrFail((int) $validated['plan_id']);

        $days = isset($validated['duration_days']) && $validated['duration_days'] !== null
            ? (int) $validated['duration_days']
            : ($validated['status'] === 'trial'
                ? max(1, (int) ($plan->trial_days ?: 1))
                : max(1, (int) ($plan->duration_days ?: 30)));

        $now = now();
        $endsAt = $now->copy()->addDays($days);

        $subscription = \Illuminate\Support\Facades\DB::transaction(function () use ($user, $plan, $validated, $now, $endsAt) {
            Subscription::where('user_id', $user->id)
                ->whereIn('status', ['active', 'trial'])
                ->update([
                    'status'       => 'cancelled',
                    'auto_renew'   => false,
                    'cancelled_at' => $now,
                    'ends_at'      => $now,
                ]);

            return Subscription::create([
                'user_id'                 => $user->id,
                'plan_id'                 => $plan->id,
                'status'                  => $validated['status'],
                'trial_ends_at'           => $validated['status'] === 'trial' ? $endsAt : null,
                'starts_at'               => $now,
                'ends_at'                 => $endsAt,
                'auto_renew'              => false,
                'gateway_subscription_id' => 'admin_manual_' . auth()->id() . '_' . Str::lower(Str::random(6)),
            ]);
        });

        AdminAuditLog::record('admin_assign_plan', 'subscriptions', $subscription->id, [
            'user_id'       => $user->id,
            'plan_id'       => $plan->id,
            'plan_name'     => $plan->name,
            'status'        => $validated['status'],
            'duration_days' => $days,
            'ends_at'       => $endsAt->toIso8601String(),
            'notes'         => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.users.show', $user->id)
            ->with('success', "Plan \"{$plan->name}\" ({$validated['status']}, {$days} days) assigned to {$user->name} successfully.");
    }

    /**
     * Revoke Active / Trial Plan for a User
     */
    public function revokeUserPlan(Request $request, int $id)
    {
        $user = User::findOrFail($id);
        $now = now();

        $affected = Subscription::where('user_id', $user->id)
            ->whereIn('status', ['active', 'trial'])
            ->update([
                'status'       => 'cancelled',
                'auto_renew'   => false,
                'cancelled_at' => $now,
                'ends_at'      => $now,
            ]);

        if ($affected === 0) {
            return redirect()
                ->route('admin.users.show', $user->id)
                ->with('error', 'No active or trial subscription found to revoke.');
        }

        AdminAuditLog::record('admin_revoke_plan', 'users', $user->id, [
            'revoked_count' => $affected,
            'reason'        => $request->input('reason', 'Admin manual revoke'),
        ]);

        return redirect()
            ->route('admin.users.show', $user->id)
            ->with('success', "Active subscription revoked for {$user->name}.");
    }

    public function toggleUserStatus(int $id)
    {
        $user = User::findOrFail($id);
        if ($user->role === 'super_admin' || $user->id === auth()->id()) {
            return back()->with('error', 'Cannot suspend or modify your own or a Super Admin account.');
        }

        $user->is_active = !$user->is_active;
        $user->suspended_at = $user->is_active ? null : now();
        $user->save();

        if (!$user->is_active) {
            $user->tokens()->delete();
            $user->forceFill(['remember_token' => null])->save();
            \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();
        }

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
            'thumbnail' => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'],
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
            'thumbnail' => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'],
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
    public function series(Request $request)
    {
        $categoryId = $request->filled('category_id') ? (int) $request->input('category_id') : null;
        $series = Series::with(['category'])
            ->withCount('episodes')
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return view('admin.series', compact('series', 'categories', 'categoryId'));
    }

    public function storeSeries(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'category_id' => 'required|exists:categories,id',
            'artist_narrator' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'thumbnail' => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'],
            'banner' => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'],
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
            'is_trending' => $request->boolean('is_trending'),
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
            'thumbnail' => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'],
            'banner' => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'],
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
            'is_trending' => $request->boolean('is_trending'),
        ]);

        AdminAuditLog::record('update_series', 'series', $id);

        return back()->with('success', 'Series updated successfully.');
    }

    public function toggleSeriesTrending(int $id)
    {
        $series = Series::findOrFail($id);
        $series->is_trending = !$series->is_trending;
        $series->save();

        AdminAuditLog::record('toggle_series_trending', 'series', $id, [
            'is_trending' => $series->is_trending,
        ]);

        return back()->with('success', $series->is_trending ? 'Marked as Trending Series.' : 'Removed from Trending Series.');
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
        $seriesId = $seriesId ?: ($request->filled('series_id') ? (int) $request->input('series_id') : null);
        $categoryId = $request->filled('category_id') ? (int) $request->input('category_id') : null;
        $mediaType = in_array($request->input('media_type'), ['video', 'audio'], true) ? $request->input('media_type') : null;

        $query = Episode::with('series.category');
        if ($mediaType) {
            $query->where('media_type', $mediaType);
        }
        if ($seriesId) {
            $query->where('series_id', $seriesId)->orderBy('episode_number');
        } elseif ($categoryId) {
            $query->whereHas('series', fn ($q) => $q->where('category_id', $categoryId))->latest();
        } else {
            $query->latest();
        }

        $episodes = $query->paginate(15)->withQueryString();
        $allSeries = Series::with('category')
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->orderBy('title')
            ->get();
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $selectedSeries = $seriesId ? Series::with('category')->find($seriesId) : null;

        return view('admin.episodes', compact('episodes', 'allSeries', 'seriesId', 'categoryId', 'mediaType', 'categories', 'selectedSeries'));
    }

    public function storeEpisode(Request $request)
    {
        $request->validate([
            'series_id' => 'required|exists:series,id',
            'media_type' => 'nullable|in:video,audio',
            'title' => 'required|string|max:200',
            'video_url' => ['required', 'string', 'max:1000', 'regex:/^(https?:\/\/|\/?(uploads|audio|video|storage)\/)/i', 'not_regex:/\.\./'],
            'episode_number' => 'required|integer|min:1',
            'duration_seconds' => 'required|integer|min:1',
            'thumbnail' => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'],
            'is_premium' => 'boolean',
        ]);

        $series = Series::findOrFail($request->series_id);
        $mediaType = $request->input('media_type', 'video');

        $episode = Episode::create([
            'series_id' => $series->id,
            'media_type' => $mediaType,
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
            'media_type' => 'nullable|in:video,audio',
            'title' => 'required|string|max:200',
            'video_url' => ['required', 'string', 'max:1000', 'regex:/^(https?:\/\/|\/?(uploads|audio|video|storage)\/)/i', 'not_regex:/\.\./'],
            'episode_number' => 'required|integer|min:1',
            'duration_seconds' => 'required|integer|min:1',
            'thumbnail' => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'],
        ]);

        $ep->update([
            'series_id' => $request->series_id,
            'media_type' => $request->input('media_type', $ep->media_type ?: 'video'),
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
    public function audio(Request $request)
    {
        $categoryId = $request->filled('category_id') ? (int) $request->input('category_id') : null;
        $albumId = $request->filled('album_id') ? (int) $request->input('album_id') : null;
        $artistId = $request->filled('artist_id') ? (int) $request->input('artist_id') : null;

        $tracks = AudioTrack::with(['album', 'category', 'artist'])
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($albumId, fn ($q) => $q->where('album_id', $albumId))
            ->when($artistId, fn ($q) => $q->where('artist_id', $artistId))
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('display_order')->orderBy('name')->get();
        $albums = AudioAlbum::orderBy('title')->get();
        $artists = \App\Models\Artist::orderBy('name')->get();
        $selectedCategory = $categoryId ? Category::find($categoryId) : null;

        return view('admin.audio', compact('tracks', 'categories', 'albums', 'artists', 'categoryId', 'albumId', 'artistId', 'selectedCategory'));
    }

    public function storeAudio(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'audio_url' => ['required', 'string', 'max:1000', 'regex:/^(https?:\/\/|\/?(uploads|audio|video|storage)\/)/i', 'not_regex:/\.\./'],
            'category_id' => 'nullable|exists:categories,id',
            'album_id' => 'nullable|exists:audio_albums,id',
            'artist_id' => 'nullable|exists:artists,id',
            'artist_narrator' => 'nullable|string|max:150',
            'duration_seconds' => 'required|integer|min:1',
            'thumbnail' => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'],
            'is_premium' => 'boolean',
        ]);

        $artist = $request->filled('artist_id') ? \App\Models\Artist::find((int) $request->artist_id) : null;

        $track = AudioTrack::create([
            'title' => $request->title,
            'slug' => Str::slug($request->title) . '-' . rand(100, 999),
            'audio_url' => $request->audio_url,
            'thumbnail' => $request->thumbnail ?: 'images/art/aarti-thali.jpg',
            'category_id' => $request->category_id,
            'album_id' => $request->album_id,
            'artist_id' => $artist?->id,
            'artist_narrator' => $request->filled('artist_narrator') ? $request->artist_narrator : ($artist?->name ?: null),
            'duration_seconds' => $request->duration_seconds,
            'lyrics' => $request->lyrics,
            'is_premium' => $request->boolean('is_premium'),
            'is_trending' => $request->boolean('is_trending'),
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
            'audio_url' => ['required', 'string', 'max:1000', 'regex:/^(https?:\/\/|\/?(uploads|audio|video|storage)\/)/i', 'not_regex:/\.\./'],
            'category_id' => 'nullable|exists:categories,id',
            'album_id' => 'nullable|exists:audio_albums,id',
            'artist_id' => 'nullable|exists:artists,id',
            'duration_seconds' => 'required|integer|min:1',
            'thumbnail' => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'],
        ]);

        $artist = $request->filled('artist_id') ? \App\Models\Artist::find((int) $request->artist_id) : null;

        $track->update([
            'title' => $request->title,
            'audio_url' => $request->audio_url,
            'thumbnail' => $request->thumbnail ?: $track->thumbnail,
            'category_id' => $request->category_id,
            'album_id' => $request->album_id,
            'artist_id' => $artist?->id,
            'artist_narrator' => $request->filled('artist_narrator') ? $request->artist_narrator : ($artist?->name ?: $track->artist_narrator),
            'duration_seconds' => $request->duration_seconds,
            'lyrics' => $request->lyrics,
            'is_premium' => $request->boolean('is_premium'),
            'is_trending' => $request->boolean('is_trending'),
        ]);

        AdminAuditLog::record('update_audio_track', 'audio_tracks', $id);

        return back()->with('success', 'Audio track updated successfully.');
    }

    public function toggleAudioTrending(int $id)
    {
        $track = AudioTrack::findOrFail($id);
        $track->is_trending = !$track->is_trending;
        $track->save();

        AdminAuditLog::record('toggle_audio_trending', 'audio_tracks', $id, [
            'is_trending' => $track->is_trending,
        ]);

        return back()->with('success', $track->is_trending ? 'Marked as Trending Bhajan.' : 'Removed from Trending Bhajans.');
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
            'trial_price' => 'nullable|numeric|min:0',
            'duration_days' => 'required|integer|min:1',
            'trial_duration_days' => 'required|integer|min:0',
            'max_devices' => 'nullable|integer|min:1|max:20',
            'billing_interval' => 'nullable|in:trial,monthly,quarterly,yearly',
            'razorpay_plan_id' => 'nullable|string|max:120',
            'badge' => 'nullable|string|max:60',
        ]);

        $baseSlug = Str::slug($request->name) ?: 'plan';
        $slug = Plan::where('slug', $baseSlug)->exists() ? ($baseSlug . '-' . strtolower(Str::random(4))) : $baseSlug;

        $plan = Plan::create([
            'name' => $request->name,
            'slug' => $slug,
            'razorpay_plan_id' => $request->input('razorpay_plan_id'),
            'description' => $request->description,
            'price' => $request->price,
            'trial_price' => $request->input('trial_price', 3),
            'currency' => 'INR',
            'billing_interval' => $request->input('billing_interval', $request->price == 0 ? 'trial' : ($request->duration_days >= 85 ? 'quarterly' : 'monthly')),
            'duration_days' => $request->duration_days,
            'trial_duration_days' => $request->trial_duration_days,
            'has_audio_access' => true,
            'has_video_access' => true,
            'has_download' => $request->boolean('has_download'),
            'max_devices' => $request->input('max_devices', 4),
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
            'trial_price' => 'nullable|numeric|min:0',
            'duration_days' => 'required|integer|min:1',
            'trial_duration_days' => 'nullable|integer|min:0',
            'max_devices' => 'nullable|integer|min:1|max:20',
            'billing_interval' => 'nullable|in:trial,monthly,quarterly,yearly',
            'razorpay_plan_id' => 'nullable|string|max:120',
            'badge' => 'nullable|string|max:60',
        ]);

        $plan->update([
            'name' => $request->name,
            'razorpay_plan_id' => $request->has('razorpay_plan_id') ? ($request->input('razorpay_plan_id') ?: null) : $plan->razorpay_plan_id,
            'description' => $request->description,
            'price' => $request->price,
            'trial_price' => $request->input('trial_price', $plan->trial_price),
            'billing_interval' => $request->input('billing_interval', $plan->billing_interval),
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
        } elseif ($tab === 'completed') {
            $query->where('status', 'completed');
        } elseif ($tab === 'refunded') {
            $query->where(fn ($q) => $q->where('status', 'refunded')->orWhere('refunded_amount', '>', 0));
        } elseif ($tab === 'disputed') {
            $query->where('status', 'disputed');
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
        abort_unless(app()->environment(['local', 'testing']), 403, 'Webhook simulator is disabled in production.');

        $data = $request->validate([
            'event' => ['required', 'in:order.completed,subscription.setup.order.completed,order.failed'],
            'phone' => ['required', 'string', 'min:8', 'max:20'],
            'name' => ['nullable', 'string', 'max:100'],
        ]);

        $plan = Plan::where('is_active', true)->orderBy('display_order')->first();
        $amounts = $plan ? $razorpayService->resolvePlanAmounts($plan) : ['setup_amount' => 3, 'recurring_amount' => 699];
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
        if ($username === '' && $password === '') {
            return back()->with('error', 'Configure PhonePe Webhook Username & Password in Settings before simulating webhooks.');
        }
        $authHeader = hash('sha256', "{$username}:{$password}");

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
            'app_name' => ['nullable', 'string', 'max:120'],
            'platform_name' => ['nullable', 'string', 'max:160'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'support_email' => ['nullable', 'email', 'max:150'],
            'support_phone' => ['nullable', 'string', 'max:40'],
            'support_hours' => ['nullable', 'string', 'max:120'],
            'footer_text' => ['nullable', 'string', 'max:2000'],
            'stream_expiry_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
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
            'fast2sms_dlt_template_id' => ['nullable', 'string', 'max:100'],
            'phonepe_env' => ['nullable', 'in:sandbox,production'],
            'phonepe_webhook_username' => ['nullable', 'string', 'max:150'],
            'phonepe_webhook_password' => ['nullable', 'string', 'max:250'],
            'phonepe_salt_key' => ['nullable', 'string', 'max:250'],
            'razorpay_key_id' => ['nullable', 'string', 'max:150'],
            'razorpay_key_secret' => ['nullable', 'string', 'max:250'],
            'razorpay_webhook_secret' => ['nullable', 'string', 'max:250'],
            'razorpay_active' => ['nullable', 'in:0,1'],
            'phonepe_salt_index' => ['nullable', 'string', 'max:10'],
            'currency' => ['nullable', 'string', 'max:10'],
            'maintenance_mode' => ['nullable', 'in:0,1'],
            'seo_default_title' => ['nullable', 'string', 'max:180'],
            'seo_default_description' => ['nullable', 'string', 'max:400'],
            'seo_default_keywords' => ['nullable', 'string', 'max:500'],
            'seo_google_verification' => ['nullable', 'string', 'max:150'],
            'seo_bing_verification' => ['nullable', 'string', 'max:150'],
            'seo_robots_policy' => ['nullable', 'string', 'max:100'],
            'seo_og_image' => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/?(images|uploads|storage)\/)/i', 'not_regex:/\.\./'],
            'seo_llms_summary' => ['nullable', 'string', 'max:2000'],
            'seo_robots_extra' => ['nullable', 'string', 'max:1000'],
            'about_us' => ['nullable', 'string', 'max:30000'],
            'privacy_policy' => ['nullable', 'string', 'max:30000'],
            'terms_conditions' => ['nullable', 'string', 'max:30000'],
            'refund_policy' => ['nullable', 'string', 'max:30000'],
            'cancellation_policy' => ['nullable', 'string', 'max:30000'],
            'delivery_policy' => ['nullable', 'string', 'max:30000'],
            'subscription_terms' => ['nullable', 'string', 'max:30000'],
            'grievance_redressal' => ['nullable', 'string', 'max:30000'],
            'contact_us' => ['nullable', 'string', 'max:30000'],
        ]);

        AppSetting::set('whatsapp_enabled', $request->boolean('whatsapp_enabled') ? '1' : '0', 'whatsapp');
        AppSetting::set('seo_allow_ai_bots', $request->boolean('seo_allow_ai_bots') ? '1' : '0', 'seo');

        $allowedKeys = [
            'app_name', 'platform_name', 'contact_email', 'support_email', 'support_phone', 'support_hours',
            'footer_text', 'currency', 'stream_expiry_minutes', 'maintenance_mode',
            'razorpay_key_id', 'razorpay_key_secret', 'razorpay_webhook_secret', 'razorpay_active',
            'phonepe_env', 'phonepe_webhook_username', 'phonepe_webhook_password', 'phonepe_salt_key', 'phonepe_salt_index',
            'whatsapp_gateway_mode', 'whatsapp_provider', 'whatsapp_template_name', 'whatsapp_language',
            'brandbaba_api_token', 'whatsapp_phone_number_id', 'whatsapp_access_token',
            'sms_gateway_mode', 'sms_gateway_provider', 'fast2sms_api_key', 'fast2sms_dlt_template_id',
            'seo_default_title', 'seo_default_description', 'seo_default_keywords', 'seo_google_verification',
            'seo_bing_verification', 'seo_robots_policy', 'seo_og_image', 'seo_llms_summary', 'seo_robots_extra',
            'about_us', 'privacy_policy', 'terms_conditions', 'refund_policy',
            'cancellation_policy', 'delivery_policy', 'subscription_terms', 'grievance_redressal', 'contact_us',
        ];

        $secretKeys = [
            'razorpay_key_secret', 'razorpay_webhook_secret', 'phonepe_webhook_password', 'phonepe_salt_key',
            'brandbaba_api_token', 'whatsapp_access_token', 'fast2sms_api_key',
        ];

        foreach ($request->only($allowedKeys) as $key => $val) {
            $cleanValue = is_string($val) ? trim($val) : $val;

            // Do not wipe stored credentials if the masked password field was left blank
            if (in_array($key, $secretKeys, true) && ($cleanValue === null || $cleanValue === '')) {
                continue;
            }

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

            if ($key === 'contact_email' && $cleanValue !== null && $cleanValue !== '') {
                AppSetting::set('support_email', $cleanValue, 'general');
            }
            if ($key === 'support_email' && $cleanValue !== null && $cleanValue !== '') {
                AppSetting::set('contact_email', $cleanValue, 'general');
            }

            if ($key === 'whatsapp_template_name') {
                AppSetting::set('whatsapp_plan_template_name', $cleanValue, 'whatsapp');
            }

            // Sync with CMS Pages table for API & Web dynamic consistency
            $cmsMap = [
                'about_us' => ['slug' => 'about-us', 'title' => 'About Us'],
                'privacy_policy' => ['slug' => 'privacy-policy', 'title' => 'Privacy Policy'],
                'terms_conditions' => ['slug' => 'terms-conditions', 'title' => 'Terms of Service'],
                'refund_policy' => ['slug' => 'refund-policy', 'title' => 'Refund Policy'],
                'cancellation_policy' => ['slug' => 'cancellation-policy', 'title' => 'Cancellation Policy'],
                'delivery_policy' => ['slug' => 'delivery-policy', 'title' => 'Digital Delivery Policy'],
                'subscription_terms' => ['slug' => 'subscription-terms', 'title' => 'Subscription & AutoPay Terms'],
                'grievance_redressal' => ['slug' => 'grievance-redressal', 'title' => 'Grievance Redressal Policy'],
                'contact_us' => ['slug' => 'contact-us', 'title' => 'Contact Us'],
            ];
            if (isset($cmsMap[$key])) {
                \App\Models\CmsPage::updateOrCreate(
                    ['slug' => $cmsMap[$key]['slug']],
                    ['title' => $cmsMap[$key]['title'], 'content' => $val ?? '', 'is_published' => true]
                );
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

    public function refundPayment(Request $request, int $id, RazorpayService $razorpayService)
    {
        $tx = PaymentTransaction::findOrFail($id);
        $data = $request->validate([
            'amount' => 'nullable|numeric|min:0.01',
            'reason' => 'nullable|string|max:250',
        ]);

        // F-13 FIX: Dual-approval refund workflow.
        // A finance user can only REQUEST a refund. Only super_admin can APPROVE and execute it.
        $role = auth()->user()?->role;

        if ($role === 'finance') {
            // Finance: mark as pending_refund_approval
            if ($tx->status !== 'completed') {
                return back()->with('error', 'Only completed transactions can be submitted for refund.');
            }
            $meta = is_array($tx->metadata) ? $tx->metadata : [];
            $meta['refund_requested_by'] = auth()->id();
            $meta['refund_requested_at'] = now()->toIso8601String();
            $meta['refund_requested_amount'] = isset($data['amount']) ? (float) $data['amount'] : (float) $tx->amount;
            $meta['refund_requested_reason'] = $data['reason'] ?? 'Finance CRM request';
            $tx->update(['status' => 'pending_refund_approval', 'metadata' => $meta]);
            AdminAuditLog::record('refund_requested', 'payment_transactions', $tx->id, [
                'requested_by' => auth()->id(),
                'amount' => $meta['refund_requested_amount'],
            ]);
            return back()->with('success', 'Refund request submitted. Awaiting Super Admin approval.');
        }

        if ($role === 'super_admin') {
            // Super Admin: approve and execute
            try {
                $refunded = $razorpayService->refundTransaction(
                    $tx,
                    isset($data['amount']) ? (float) $data['amount'] : null,
                    (string) ($data['reason'] ?: 'Admin CRM refund approved by Super Admin')
                );
                AdminAuditLog::record('refund_approved_executed', 'payment_transactions', $tx->id, [
                    'approved_by'     => auth()->id(),
                    'refund_reference' => $refunded->refund_reference,
                    'refunded_amount'  => $refunded->refunded_amount,
                ]);
                return back()->with('success', "Refund {$refunded->refund_reference} (₹" . number_format((float) $refunded->refunded_amount, 2) . ') approved and processed.');
            } catch (Exception $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        return back()->with('error', 'You do not have permission to process refunds.');
    }

    public function supportTickets(Request $request)
    {
        $status = (string) $request->query('status', 'all');
        $tickets = SupportRequest::with('user')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.support_tickets', compact('tickets', 'status'));
    }

    public function updateSupportTicket(Request $request, int $id)
    {
        $ticket = SupportRequest::findOrFail($id);
        $data = $request->validate([
            'status' => 'required|in:open,in_progress,resolved,closed',
            'admin_notes' => 'nullable|string|max:1500',
        ]);

        $ticket->update([
            'status' => $data['status'],
            'admin_notes' => $data['admin_notes'] ?? $ticket->admin_notes,
            'resolved_at' => in_array($data['status'], ['resolved', 'closed'], true) ? ($ticket->resolved_at ?? now()) : null,
        ]);

        AdminAuditLog::record('update_support_ticket', 'support_requests', $ticket->id, [
            'ticket_reference' => $ticket->ticket_reference,
            'status' => $data['status'],
        ]);

        return back()->with('success', "Support ticket {$ticket->ticket_reference} updated.");
    }
}
