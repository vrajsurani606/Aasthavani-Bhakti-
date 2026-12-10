@extends('layouts.app')

@section('title', __('Profile') . ' — ' . __('Bhakti Stream'))

@section('content')
<div class="page-container">
    <h1 class="page-title mb-5">Devotee Profile & Preferences</h1>

    @guest
        <div class="surface-panel p-10 text-center max-w-xl mx-auto">
            <h2 class="font-display text-xl font-bold text-ink mb-2">Login Required</h2>
            <p class="text-sm text-ink-muted mb-5">Sign in with your mobile OTP to manage your profile, VIP membership, and preferences.</p>
            <button type="button" onclick="openLoginModal()" class="btn-accent">{{ __('Login / OTP') }}</button>
        </div>
    @else
        @if(session('success'))
            <div class="mb-5 rounded-xl bg-emerald-500/15 border border-emerald-500/35 text-emerald-700 dark:text-emerald-300 px-4 py-3 text-sm font-semibold">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="md:col-span-2 surface-panel p-6">
                <h2 class="font-display text-lg font-bold text-ink mb-4">Account Information</h2>
                <form method="POST" action="{{ route('client.profile.update') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-ink-muted mb-1.5">Full Name</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="field-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-muted mb-1.5">Mobile Number</label>
                        <input type="text" value="{{ $user->phone_country_code }} {{ $user->phone }}" readonly class="field-input opacity-75">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-muted mb-1.5">Email Address</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="field-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-muted mb-1.5">Preferred Language</label>
                        <select name="language_preference" class="field-input">
                            <option value="gu" {{ $user->language_preference === 'gu' ? 'selected' : '' }}>ગુજરાતી (Gujarati)</option>
                            <option value="hi" {{ $user->language_preference === 'hi' ? 'selected' : '' }}>हिन्दी (Hindi)</option>
                            <option value="sa" {{ $user->language_preference === 'sa' ? 'selected' : '' }}>संस्कृतम् (Sanskrit)</option>
                            <option value="en" {{ $user->language_preference === 'en' ? 'selected' : '' }}>English</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-accent">{{ __('Save') }}</button>
                </form>

                <div class="mt-6 pt-5 border-t border-theme flex flex-wrap items-center justify-between gap-3">
                    <form method="POST" action="{{ route('web.auth.logout') }}">
                        @csrf
                        <button type="submit" class="btn-ghost !text-ink-2">
                            <i data-lucide="log-out" class="w-4 h-4"></i> {{ __('Logout') }}
                        </button>
                    </form>

                    @if(!$user->isSuperAdmin())
                        <button type="button" onclick="document.getElementById('deleteAccountModal')?.classList.add('is-open')" class="btn-ghost !border-red-500/40 !text-red-600 hover:!bg-red-500/10">
                            <i data-lucide="trash-2" class="w-4 h-4"></i> Delete Account
                        </button>
                    @endif
                </div>

                @if($errors->has('delete_account') || $errors->has('confirm_delete'))
                    <div class="mt-4 rounded-xl bg-red-500/10 border border-red-500/35 text-red-600 px-4 py-3 text-xs font-semibold">
                        {{ $errors->first('delete_account') ?: $errors->first('confirm_delete') }}
                    </div>
                @endif
            </div>

            <div class="space-y-5">
                <div class="surface-panel p-5">
                    <h3 class="font-display text-base font-bold text-ink mb-2">Membership Status</h3>
                    @if($subscription)
                        <span class="badge-vip mb-2"><i data-lucide="crown" class="w-3.5 h-3.5"></i> {{ $subscription->plan->name ?? 'VIP' }}</span>
                        <p class="text-xs text-ink-2">Valid until {{ $subscription->ends_at?->format('d M Y') }}</p>
                    @else
                        <p class="text-xs text-ink-muted mb-3">You are currently on the free plan.</p>
                        <a href="{{ route('client.pricing') }}" class="btn-accent w-full !text-xs no-underline">Upgrade to VIP</a>
                    @endif
                </div>

                <div class="surface-panel p-5">
                    <h3 class="font-display text-base font-bold text-ink mb-3">{{ __('Notifications') }}</h3>
                    @forelse($notifications as $n)
                        <div class="pb-2.5 mb-2.5 border-b border-theme last:border-0 last:mb-0 last:pb-0">
                            <div class="text-xs font-bold text-ink">{{ $n->title }}</div>
                            <div class="text-[11px] text-ink-muted mt-0.5">{{ $n->body }}</div>
                        </div>
                    @empty
                        <p class="text-xs text-ink-muted">No recent notifications.</p>
                    @endforelse
                </div>
            </div>
        </div>

        @if(!$user->isSuperAdmin())
            <div id="deleteAccountModal" class="bhakti-modal-backdrop" onclick="if(event.target===this) this.classList.remove('is-open')">
                <div class="bhakti-modal-card max-w-md">
                    <button type="button" onclick="document.getElementById('deleteAccountModal')?.classList.remove('is-open')" class="player-icon-btn !absolute top-4 right-4">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                    <div class="w-12 h-12 rounded-2xl bg-red-500/15 text-red-600 grid place-items-center mb-4">
                        <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                    </div>
                    <h3 class="font-display text-xl font-extrabold text-ink">Delete Account Permanently?</h3>
                    <p class="text-sm text-ink-muted mt-2 leading-relaxed">
                        This will permanently delete your profile, personal playlists, favorites, watch/listening history, connected devices, and cancel any active subscription. You can sign up again later using your mobile number.
                    </p>
                    <form method="POST" action="{{ route('client.profile.destroy') }}" class="mt-5 space-y-4">
                        @csrf
                        @method('DELETE')
                        <label class="flex items-start gap-2.5 text-xs text-ink-2 cursor-pointer select-none">
                            <input type="checkbox" name="confirm_delete" value="1" required class="mt-0.5 rounded border-theme text-red-600 focus:ring-red-500">
                            <span>I understand that this action cannot be undone and want to permanently delete my account.</span>
                        </label>
                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" onclick="document.getElementById('deleteAccountModal')?.classList.remove('is-open')" class="btn-ghost">Cancel</button>
                            <button type="submit" class="px-5 py-2.5 rounded-full bg-red-600 hover:bg-red-700 text-white text-sm font-bold border-0 cursor-pointer transition">
                                Yes, Delete Account
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endguest
</div>
@endsection
