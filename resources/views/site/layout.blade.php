<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title . ' · ' : '' }}QsoundsXpro</title>
    <meta name="description" content="{{ $description ?? 'QsoundsXpro is the practice studio for drummers and musicians: pull any song into stems, loop the hard part, build grooves in a step sequencer and record yourself against the click.' }}">
    <meta name="theme-color" content="#0D0C15">
    <meta name="color-scheme" content="dark light">
    {{-- The saved theme (or the computer's) before the page paints, so it never flashes the wrong one. --}}
    <script>(function(){var t;try{t=localStorage.getItem('qs-theme')}catch(e){}if(!t){t=matchMedia('(prefers-color-scheme: light)').matches?'light':'dark'}document.documentElement.setAttribute('data-theme',t)})();</script>
    <meta property="og:title" content="{{ $title ?? 'QsoundsXpro' }}">
    <meta property="og:description" content="{{ $description ?? 'Practise like the band is in the room: stems, loops, grooves and a timing coach.' }}">
    <meta property="og:type" content="website">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/qsounds-icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta property="og:image" content="{{ asset('images/og-image.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ asset('images/og-image.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v=1">
    <script src="{{ asset('js/site.js') }}?v=1" defer></script>
</head>
<body>
<div class="top-bar">
    <header class="top" id="top">
        <a class="brand" href="{{ route('home') }}" aria-label="QsoundsXpro home"><img class="mark" src="{{ asset('images/qsounds-icon.svg') }}" alt="" width="30" height="30"><span>Qsounds<b style="color: var(--p3)">X</b><b>pro</b></span></a>

        <nav class="nav">
            <a href="{{ route('home') }}#features">Features</a>
            <a href="{{ route('grooves') }}" @class(['on' => request()->routeIs('grooves')])>Grooves</a>
            <a href="{{ route('changelog') }}" @class(['on' => request()->routeIs('changelog')])>What's new</a>
            <a href="{{ route('downloads') }}" @class(['on' => request()->routeIs('downloads')])>Downloads</a>
            <a href="{{ route('pricing') }}" @class(['on' => request()->routeIs('pricing')])>Pricing</a>
            <a href="{{ route('help') }}" @class(['on' => request()->routeIs('help')])>Help</a>
        </nav>
        <div class="right">
            <button class="icon-btn theme-toggle" type="button" data-theme-toggle aria-label="Switch theme">
                <svg class="moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/></svg>
                <svg class="sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            </button>
            @auth
                @if (auth()->user()->isAdmin())<a href="{{ route('admin.dashboard') }}" class="btn btn-gold btn-sm hide-sm">Admin</a>@endif
                <a href="{{ route('account') }}" class="btn btn-line btn-sm hide-sm">{{ \Illuminate\Support\Str::limit(auth()->user()->name, 22) }}</a>
                <form method="post" action="{{ route('logout') }}" class="hide-sm">@csrf<button class="btn btn-line btn-sm">Sign out</button></form>
            @else
                <a href="{{ route('login') }}" class="btn btn-line btn-sm hide-sm">Sign in</a>
                <a class="btn btn-gold btn-sm hide-sm" href="{{ route('downloads') }}">Get the app</a>
            @endauth
            <button class="icon-btn menu-toggle" type="button" aria-label="Menu" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
        </div>
    </header>
</div>
<div class="wrap">
    @if (session('notice'))<div class="notice">{{ session('notice') }}</div>@endif
    @if ($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
</div>
@yield('content')
<footer>
    <div class="foot">
        <div>
            <a class="brand" href="{{ route('home') }}" style="margin-bottom: 14px"><img class="mark" src="{{ asset('images/qsounds-icon.svg') }}" alt="" width="30" height="30"><span>Qsounds<b style="color: var(--p3)">X</b><b>pro</b></span></a>
            <p class="dim" style="font-size: 14px; max-width: 320px; margin: 0">The practice studio for drummers and musicians, on iPhone, iPad, Android, Mac and Windows. Most of it works with no internet at all.</p>
        </div>
        <div>
            <h4>Product</h4>
            <a href="{{ route('home') }}#features">Features</a>
            <a href="{{ route('grooves') }}">Groove library</a>
            <a href="{{ route('changelog') }}">What's new</a>
            <a href="{{ route('downloads') }}">Downloads</a>
            <a href="{{ route('pricing') }}">Pricing</a>
        </div>
        <div>
            <h4>Help</h4>
            <a href="{{ route('help') }}">Getting started</a>
            <a href="{{ route('home') }}#faq">Questions</a>
            <a href="{{ route('contact') }}">Contact us</a>
            @if (config('site.whatsapp'))<a href="{{ config('site.whatsapp') }}" rel="noopener" target="_blank">WhatsApp community</a>@endif
            @if (config('site.youtube'))<a href="{{ config('site.youtube') }}" rel="noopener" target="_blank">YouTube</a>@endif
            @if (config('site.instagram'))<a href="{{ config('site.instagram') }}" rel="noopener" target="_blank">Instagram</a>@endif
        </div>
        <div>
            <h4>Account</h4>
            @auth
                <a href="{{ route('account') }}">My account</a>
                @if (auth()->user()->isAdmin())<a href="{{ route('admin.dashboard') }}">Admin dashboard</a>@endif
            @else
                <a href="{{ route('login') }}">Sign in</a>
                <a href="{{ route('register') }}">Create an account</a>
            @endauth
            <a href="{{ route('privacy') }}">Privacy</a>
        </div>
    </div>
    <div class="credits">
        <span>Developed by <b>{{ config('site.developer') }}</b></span>
        <span>© {{ date('Y') }} QsoundsXpro</span>
    </div>
</footer>
</body>
</html>
