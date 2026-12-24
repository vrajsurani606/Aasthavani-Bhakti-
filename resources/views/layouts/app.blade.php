@php
    $locale = $currentLocale ?? 'en';
    $seo = app(\App\Services\Seo\SeoService::class)->resolveForRequest(request(), array_filter([
        'title' => trim($__env->yieldContent('title')),
        'description' => trim($__env->yieldContent('meta_description')),
        'keywords' => trim($__env->yieldContent('meta_keywords')),
        'image' => trim($__env->yieldContent('og_image')),
    ]));
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seo['title'] }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    <meta name="robots" content="{{ $seo['robots'] }}">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/brand/aasthavani-icon-3d.jpg') }}">
    @php
        $viteManifestPath = public_path('build/manifest.json');
        $viteManifest = file_exists($viteManifestPath) ? json_decode(file_get_contents($viteManifestPath), true) : [];
        $viteCssFile = $viteManifest['resources/css/app.css']['file'] ?? null;
        $viteJsFile = $viteManifest['resources/js/app.js']['file'] ?? null;
    @endphp
    @if($viteCssFile && $viteJsFile)
        <link rel="stylesheet" href="{{ asset('build/' . $viteCssFile) }}">
        <script type="module" src="{{ asset('build/' . $viteJsFile) }}"></script>
    @else
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @yield('styles')
</head>
<body class="bg-[#09090b] text-zinc-100 antialiased min-h-screen flex flex-col">
    <header class="av-header print:hidden">
        <div class="av-header-inner">
            <a href="{{ route('admin.login') }}" class="flex items-center gap-3 no-underline">
                <img src="{{ asset('images/brand/aasthavani-icon-3d.jpg') }}" alt="Aasthavani" class="w-10 h-10 rounded-xl object-cover border border-orange-500/40">
                <div class="flex flex-col leading-tight">
                    <span class="text-base font-bold text-white">Aastha Vani</span>
                    <span class="text-[11px] font-semibold text-orange-500">Compliance &amp; Legal</span>
                </div>
            </a>
            <a href="{{ route('admin.login') }}" class="av-login-pill">Admin Login</a>
        </div>
    </header>

    <main class="flex-1 py-8">
        @yield('content')
    </main>

    <footer class="av-footer print:hidden mt-auto">
        <div class="max-w-[1320px] mx-auto px-5 sm:px-8 py-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 text-xs text-zinc-600">
                <div>
                    <strong class="text-zinc-900">PARTH INFOTECH</strong> (Proprietor: PARTHKUMAR AMARATBHAI JOSHI) &bull;
                    <span class="font-mono text-zinc-800">GSTIN: 24CTYPJ4058C1ZH</span> &bull;
                    <span>Support: <a href="mailto:support@aasthavani.com" class="text-orange-600 hover:underline">support@aasthavani.com</a> &bull; +91 97240 85965</span>
                    <div class="text-zinc-500 mt-1">First Floor, Shop No 3G, 3F, M H Desai Complex, Deodar, Dist: Vav Tharad, Gujarat - 385330</div>
                </div>
                <div class="flex flex-wrap gap-x-4 gap-y-1">
                    <a href="{{ route('client.about') }}" class="text-zinc-600 hover:text-zinc-900 no-underline">About Us</a>
                    <a href="{{ route('client.contact') }}" class="text-zinc-600 hover:text-zinc-900 no-underline">Contact Us</a>
                    <a href="{{ route('client.privacy') }}" class="text-zinc-600 hover:text-zinc-900 no-underline">Privacy Policy</a>
                    <a href="{{ route('client.terms') }}" class="text-zinc-600 hover:text-zinc-900 no-underline">Terms &amp; Conditions</a>
                    <a href="{{ route('client.refund') }}" class="text-zinc-600 hover:text-zinc-900 no-underline">Refund Policy</a>
                    <a href="{{ route('client.cancellation') }}" class="text-zinc-600 hover:text-zinc-900 no-underline">Cancellation</a>
                    <a href="{{ route('client.delivery') }}" class="text-zinc-600 hover:text-zinc-900 no-underline">Delivery</a>
                    <a href="{{ route('client.subscription_terms') }}" class="text-zinc-600 hover:text-zinc-900 no-underline">Subscription Terms</a>
                    <a href="{{ route('client.grievance') }}" class="text-zinc-600 hover:text-zinc-900 no-underline">Grievance</a>
                </div>
            </div>
        </div>
    </footer>
    @yield('scripts')
</body>
</html>
