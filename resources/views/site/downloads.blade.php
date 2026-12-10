@extends('site.layout', ['title' => 'Downloads', 'description' => 'Get QsoundsXpro for iPhone, iPad, Android, Mac and Windows.'])
@section('content')
<section class="page-head" style="padding-bottom: 24px">
    <div class="bg-grid"></div>
    <div class="wrap reveal" style="position: relative">
        <span class="kicker">Downloads</span>
        <h1>Take it to the kit tonight</h1>
        <p class="lead" style="max-width: 680px">QsoundsXpro runs on your phone, your tablet and your computer. Sign in with the same account on each and your grooves and stems follow you.</p>
    </div>
</section>

<section style="padding-top: 0">
    <div class="wrap">
        <div class="dl-product reveal">
            <div class="dl-head">
                <span class="name">QsoundsXpro</span>
                <span class="pill">{{ $latest ? 'V' . $latest[0] : 'SOON' }}</span>
                <span class="dim" style="font-size: 14px">The practice studio for drummers and musicians</span>
                <a href="{{ route('changelog') }}" style="margin-left: auto; font-size: 14px">Release notes</a>
            </div>
            <div class="dl-cols" style="grid-template-columns: repeat(2, minmax(0, 1fr))">
                @foreach ($stores as $os => $s)
                    <div class="dl-col" @if ($loop->index >= 2) style="border-top: 1px solid var(--line)" @endif>
                        <h3 style="display: flex; gap: 10px; align-items: center"><span style="width: 20px; display: inline-flex">@include('site.partials.os-icon', ['os' => $os])</span>{{ $s['name'] }}</h3>
                        <div class="req">{{ $s['req'] }}</div>
                        @if ($s['url'])
                            <a class="dl-link" href="{{ $s['url'] }}" rel="noopener"><span>{{ $s['store'] }}</span><small>{{ strtoupper($os) }}</small></a>
                        @else
                            <span class="pill pill-amber">Coming soon</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div class="grid3" style="margin-top: 32px">
            <div class="card reveal"><span class="kicker">Phones</span><p class="muted" style="margin: 0">Put the phone on the music stand or the floor tom. Headphones or a small speaker make the click easier to hear over the kit.</p></div>
            <div class="card reveal"><span class="kicker">Mac and Windows</span><p class="muted" style="margin: 0">The computer edition adds the arranger, mixer and sample library with your own folders of sounds. On Windows, choose "More info" then "Run anyway" if SmartScreen asks.</p></div>
            <div class="card reveal"><span class="kicker">Your account</span><p class="muted" style="margin: 0">Sign in with Google, Apple or e-mail. You can <a href="{{ route('register') }}">create an account here</a> first if you like.</p></div>
        </div>
    </div>
</section>
@endsection
