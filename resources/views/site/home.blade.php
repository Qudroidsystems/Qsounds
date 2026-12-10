@extends('site.layout')
@section('content')
@php
    $icon = [
        'stems'  => '<path d="M4 6h16M4 10h10M4 14h13M4 18h7"/>',
        'loop'   => '<path d="M17 2l3 3-3 3"/><path d="M3 11V9a4 4 0 0 1 4-4h13M7 22l-3-3 3-3"/><path d="M21 13v2a4 4 0 0 1-4 4H4"/>',
        'grid'   => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'book'   => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5M9 7h6"/>',
        'mic'    => '<path d="M12 3a3 3 0 0 0-3 3v6a3 3 0 0 0 6 0V6a3 3 0 0 0-3-3z"/><path d="M19 11a7 7 0 0 1-14 0M12 18v3"/>',
        'spark'  => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>',
        'mixer'  => '<path d="M6 3v18M12 3v18M18 3v18"/><rect x="4" y="13" width="4" height="3" rx="1"/><rect x="10" y="7" width="4" height="3" rx="1"/><rect x="16" y="15" width="4" height="3" rx="1"/>',
        'off'    => '<path d="M2 2l20 20"/><path d="M8.5 16.4a5 5 0 0 1 7 0M5 12.9a10 10 0 0 1 4.2-2.7M19 12.9a10 10 0 0 0-2.4-1.7M12 20h.01"/>',
    ];
    $voices = [['kick', 'KICK', '#7C5CFF'], ['snare', 'SNARE', '#FF8A3D'], ['hat', 'HI-HAT', '#3BC9DB'], ['perc', 'SHEKERE', '#E05AD8']];
    $stems = [['drums', 'Drums', '#FF8A3D'], ['bass', 'Bass', '#7C5CFF'], ['vocals', 'Vocals', '#E05AD8'], ['other', 'Keys & guitar', '#3BC9DB']];
@endphp

{{-- Hero: words on the left, QsoundsXpro playing on the right --}}
<section class="hero">
    <div class="bg-grid"></div><div class="bg-light"></div>
    <div class="wrap hero-in">
        <div>
            <a class="eyebrow reveal" href="{{ route('changelog') }}"><span class="badge">NEW</span>QsoundsXpro {{ $latest ? 'v' . $latest[0] : '' }} · see what's new →</a>
            <h1 class="reveal" style="--d: .08s">Practise every <span class="rotator"><span class="on">groove</span><span>song</span><span>fill</span><span>tempo</span></span><br>like the band<br><span class="grad-text">is in the room.</span></h1>
            <p class="lead reveal" style="--d: .16s">Pull any song apart into drums, bass, vocals and the rest. Mute the drummer and play the part yourself, loop the hard bar, slow it down, build your own grooves and hear exactly where you rush.</p>
            <div class="reveal" style="--d: .24s">@include('site.partials.store-buttons')</div>
            <div class="hero-note reveal" style="--d: .3s"><span>Free to start</span><span>Works offline</span><span>Phone, tablet and computer</span></div>
        </div>

        <div class="demo reveal" style="--d: .2s" id="demo" data-grooves='@json($grooves)' aria-label="A groove playing in the QsoundsXpro step sequencer, with a song's stems underneath">
            <div class="float-card a"><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">{!! $icon['off'] !!}</svg></span><span><b>No internet needed</b><small>Sequencer, looper, recorder</small></span></div>
            <div class="float-card b"><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">{!! $icon['stems'] !!}</svg></span><span><b>4 stems from any song</b><small>Drums · bass · vocals · other</small></span></div>
            <div class="demo-window">
                <div class="demo-bar"><i></i><i></i><i></i><span class="t">QSOUNDSXPRO · <span data-groove>AFROBEAT</span></span><span class="rec">PLAYING</span></div>
                <div class="demo-body">
                    <div class="seq">
                        @foreach ($voices as [$k, $n, $c])
                            <div class="seq-row" data-voice="{{ $k }}" style="--c: {{ $c }}"><span class="nm">{{ $n }}</span>@for ($s = 0; $s < 16; $s++)<i></i>@endfor</div>
                        @endforeach
                    </div>
                    <div class="seq-info"><span><b data-bpm>112</b> BPM · 4/4 · SWING 54%</span><span>STEP <b data-step>1.1</b></span></div>
                    <div class="demo-heard">
                        <div class="lbl">STEMS · "SUNDAY MORNING" <span class="wave"><i></i><i></i><i></i><i></i><i></i></span></div>
                        <div class="stems">
                            @foreach ($stems as [$k, $n, $c])
                                <div class="stem" data-stem="{{ $k }}" style="--c: {{ $c }}"><span class="nm">{{ $n }}@if ($k === 'drums')<span class="m">M</span>@endif</span><span class="lane">@for ($i = 0; $i < 36; $i++)<i style="animation-delay: -{{ ($i * 37 + strlen($k) * 13) % 100 / 100 }}s"></i>@endfor</span></div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Styles in the groove library --}}
<div class="marquee-label">GROOVES FROM EVERY CORNER OF THE STAGE</div>
<div class="marquee" aria-label="Afrobeat, highlife, jùjú, fuji, amapiano, gospel, praise, reggae, jazz, rock, funk and more">
    <div class="marquee-track">
        @foreach ([1, 2] as $copy)
            @foreach (['Afrobeat', 'Highlife', 'Jùjú', 'Fuji', 'Amapiano', 'Gospel 12/8', 'Praise', 'Reggae', 'Jazz', 'Rock', 'Funk', 'Hip-hop'] as $w)
                <span class="item" @if ($copy === 2) aria-hidden="true" @endif>{{ mb_strtoupper($w) }}</span>
            @endforeach
        @endforeach
    </div>
</div>

{{-- How a practice session flows --}}
<section>
    <div class="wrap">
        <div class="section-head center reveal">
            <span class="kicker">A practice session</span>
            <h2>From "I can't play that" to "again, faster"</h2>
            <p class="lead">Built for drummers first, and just as handy for bass players, keys, guitarists and singers.</p>
        </div>
        <div class="flow">
            @foreach ([
                ['Pull it apart', 'Bring in a song and QsoundsXpro splits it into drums, bass, vocals and the rest, with its tempo and key.'],
                ['Loop the hard part', 'Mark the bar you keep missing, slow it down without changing the pitch, and repeat it until it sits.'],
                ['Play it yourself', 'Mute the drums and play along, or build the groove step by step in the sequencer and play with that.'],
                ['Hear the truth', 'Record yourself against the click. The timing report shows where you rush, drag and drop beats.'],
            ] as $i => [$t, $d])
                <div class="flow-step reveal" style="--d: {{ $i * .12 }}s"><div class="n">0{{ $i + 1 }}</div><h3>{{ $t }}</h3><p>{{ $d }}</p></div>
            @endforeach
        </div>
    </div>
</section>

{{-- Features --}}
<section id="features" style="padding-top: 20px">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker">What it does</span>
            <h2>A whole rehearsal room in your pocket</h2>
            <p class="lead">One app with the tools musicians usually juggle five apps for, sharing one transport, one tempo and the same keys.</p>
        </div>
        <div class="bento">
            <div class="card feature wide reveal" style="--c: #FF8A3D">
                <div class="ic"><svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">{!! $icon['stems'] !!}</svg></div>
                <h3 style="margin-top: 18px">Stem separation for any song</h3>
                <p>Drums, bass, vocals and everything else on their own tracks. Mute, solo, set levels and loop between two points. Make a drumless version to play over, or a drums-only one to learn the part.</p>
                <div class="art"><div class="art-wave">@for ($i = 0; $i < 48; $i++)<i style="animation-delay: -{{ ($i * 37 % 100) / 100 }}s"></i>@endfor</div></div>
            </div>
            <div class="card feature reveal" style="--d: .08s; --c: #7C5CFF">
                <div class="ic"><svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">{!! $icon['grid'] !!}</svg></div>
                <h3 style="margin-top: 18px">Step sequencer</h3>
                <p>Velocity, repeats, chance and pitch on every step, swing, any time signature and 12 pattern slots.</p>
                <div class="art art-steps">@for ($s = 0; $s < 16; $s++)<i @class(['on' => in_array($s, [0, 3, 6, 8, 10, 12, 14])]) style="animation-delay: {{ $s * .03 }}s"></i>@endfor</div>
            </div>
            @foreach ([
                ['loop', '#3BC9DB', 'Looper and tempo trainer', 'A–B loops on any track, a click that speeds up a little every few bars, and gap training that drops the click to test your time.'],
                ['book', '#E05AD8', 'Groove library', 'Afrobeat, highlife, jùjú, fuji, amapiano, gospel 12/8 and more, each with a suggested tempo range and how to play it.'],
            ] as $i => [$ic, $c, $t, $d])
                <div class="card feature reveal" style="--d: {{ $i * .08 }}s; --c: {{ $c }}">
                    <div class="ic"><svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">{!! $icon[$ic] !!}</svg></div>
                    <h3 style="margin-top: 18px">{{ $t }}</h3><p>{{ $d }}</p>
                </div>
            @endforeach
            <div class="card feature reveal" style="--d: .16s; --c: #3EE07A">
                <div class="ic"><svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">{!! $icon['mic'] !!}</svg></div>
                <h3 style="margin-top: 18px">Recorder and timing coach</h3>
                <p>Record, cut, trim, fade and clean up takes, then see how close every hit landed to the beat.</p>
                <div class="art art-meter"><i></i></div>
            </div>
            @foreach ([
                ['spark', '#B07CF2', 'AI help', 'Describe a groove ("laid-back highlife, ghost notes on the snare") and get it in the sequencer, or let the coach read your timing report.'],
                ['mixer', '#FFB45E', 'Arranger and mixer', 'Chain patterns into intro, verse and chorus, set levels and drive per drum, and export the whole song as audio.'],
                ['off', '#6BA4FF', 'Offline first', 'Metronome, sequencer, grooves, looper and recorder need no internet. Sign in only to sync and to separate songs.'],
            ] as $i => [$ic, $c, $t, $d])
                <div class="card feature reveal" style="--d: {{ $i * .08 }}s; --c: {{ $c }}">
                    <div class="ic"><svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">{!! $icon[$ic] !!}</svg></div>
                    <h3 style="margin-top: 18px">{{ $t }}</h3><p>{{ $d }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- One account, every device --}}
<section style="padding-top: 20px">
    <div class="wrap">
        <div class="section-head center reveal">
            <span class="kicker">One account</span>
            <h2>Your grooves follow you to every device</h2>
            <p class="lead">Build a pattern on the laptop at home and it is on your phone at rehearsal. Songs you separate are ready everywhere you sign in.</p>
        </div>
        <div class="hub reveal">
            <svg class="lines" viewBox="0 0 1000 420" preserveAspectRatio="none" aria-hidden="true">
                @foreach ([[300, 90], [300, 210], [300, 330]] as [$x, $y])
                    <path d="M500 210 C 420 210, 380 {{ $y }}, {{ $x }} {{ $y }}"/><path class="flowing" d="M500 210 C 420 210, 380 {{ $y }}, {{ $x }} {{ $y }}"/>
                @endforeach
                @foreach ([[700, 90], [700, 210], [700, 330]] as [$x, $y])
                    <path d="M500 210 C 580 210, 620 {{ $y }}, {{ $x }} {{ $y }}"/><path class="flowing" d="M500 210 C 580 210, 620 {{ $y }}, {{ $x }} {{ $y }}"/>
                @endforeach
            </svg>
            <div class="hub-grid">
                <div class="hub-col">
                    @foreach ([['iPhone', 'Practice pad, metronome and grooves'], ['Android phone', 'Same app, same account'], ['iPad and tablets', 'Big sequencer grid at the kit']] as [$t, $d])
                        <div class="hub-node"><span class="s"><i></i></span><span><b>{{ $t }}</b><small>{{ $d }}</small></span></div>
                    @endforeach
                </div>
                <div class="hub-center">
                    <div class="laptop"><div class="lid"><div><i></i><i class="live"></i><i></i><i></i></div></div><div class="base"></div></div>
                    <p class="mono dim" style="margin-top: 18px">Your Qsounds account</p>
                </div>
                <div class="hub-col">
                    @foreach ([['Mac', 'Arranger, mixer and recorder'], ['Windows', 'The full studio on a PC'], ['Qsounds server', 'Separates songs while you practise']] as [$t, $d])
                        <div class="hub-node"><span class="s"><i></i></span><span><b>{{ $t }}</b><small>{{ $d }}</small></span></div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- What's new --}}
@if ($latest)
<section id="whats-new" style="padding-top: 20px">
    <div class="wrap">
        <div class="release">
            <div class="reveal">
                <span class="kicker">Release {{ $latest[0] }}</span>
                <h2>What's new in QsoundsXpro {{ $latest[0] }}</h2>
                <p class="lead">{{ $latest[2] }}</p>
                <div class="row" style="margin-top: 22px">
                    <a class="btn btn-gold" href="{{ route('downloads') }}">Get {{ $latest[0] }} <span class="arrow">→</span></a>
                    <a class="btn btn-line" href="{{ route('changelog') }}">All release notes</a>
                </div>
            </div>
            <div class="card reveal" style="--d: .1s">
                @foreach (array_slice($latest[3], 0, 6) as $i => $line)
                    <div class="change"><span class="n">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span><span>{{ $line }}</span></div>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endif

{{-- Numbers --}}
<section style="padding-top: 20px">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker">Qsounds so far</span>
            <h2>Growing one player at a time</h2>
        </div>
        <div class="numbers">
            @foreach ([['players', 'Players'], ['grooves', 'Grooves in the library'], ['patterns', 'Patterns built'], ['stems', 'Songs separated']] as $i => [$k, $label])
                <div class="reveal" style="--d: {{ $i * .08 }}s"><div class="v" @if ($stats[$k] !== null) data-count="{{ $stats[$k] }}" @endif>{{ $stats[$k] === null ? '—' : 0 }}</div><div class="k">{{ $label }}</div></div>
            @endforeach
        </div>
    </div>
</section>

{{-- Tempo trainer --}}
<section style="padding-top: 20px">
    <div class="wrap">
        <div class="card timer-card reveal">
            <div class="clock" data-trainer data-from="80" data-to="120"><div class="mono" style="opacity: .6">Tempo trainer</div><div class="time">80</div><div class="mono" style="opacity: .6">BPM · +2 every 4 bars</div><span class="bar"></span></div>
            <div>
                <span class="kicker">Get faster, cleanly</span>
                <h2 style="font-size: 32px">Speed comes from slow, even practice</h2>
                <p class="muted" style="margin: 0 0 20px; font-size: 16px">Set where you start and where you want to be. The click climbs a little at a time, and gap training drops it for a bar or two so you learn to keep the time yourself.</p>
                <a class="btn btn-line" href="{{ route('downloads') }}">Start practising <span class="arrow">→</span></a>
            </div>
        </div>
    </div>
</section>

{{-- Questions --}}
<section id="faq">
    <div class="wrap" style="max-width: 900px">
        <div class="section-head reveal"><span class="kicker">Questions</span><h2>Good to know</h2></div>
        <div class="reveal">
        @include('site.partials.faq', ['faq' => [
            ['Does QsoundsXpro need the internet?', 'Only for stem separation, AI help and syncing between devices. The metronome, tempo trainer, sequencer, groove library, looper, arranger and recorder all work with no connection, and you do not even need an account for them.'],
            ['Which songs can I separate?', 'Songs you own or have the right to use for practice: your own recordings, tracks you bought, band rehearsals. Separated stems stay in your account and are not shared with anyone.'],
            ['Is it only for drummers?', 'Drummers get the most tools, but bass players, keyboardists, guitarists and singers use the stems, loops, tempo changes and recorder the same way: mute your part and play it yourself.'],
            ['Can I use my own drum sounds?', 'Yes. Point the sample library at a folder of your sounds and assign them to the kit. The sequencer and arranger then play with your samples.'],
            ['Which devices does it run on?', 'iPhone, iPad, Android phones and tablets, Mac and Windows. One account signs in on all of them, with Google, Apple or e-mail.'],
            ['I forgot my password.', 'Ask for a reset code on the sign-in page, here or in the app. The same 6-digit code works in both.'],
        ]])
        </div>
    </div>
</section>

{{-- Call to action --}}
<section style="padding-top: 0">
    <div class="wrap">
        <div class="cta reveal">
            <div>
                <span class="kicker">Ready when you are</span>
                <h2 style="margin: 0">Play along tonight</h2>
                <p class="muted" style="margin: 8px 0 0">Free to start on every device. Go Pro when you want to pull songs apart.</p>
            </div>
            <div class="row">
                <a class="btn btn-gold btn-lg" href="{{ route('downloads') }}">Get QsoundsXpro <span class="arrow">→</span></a>
                <a class="btn btn-line btn-lg" href="{{ route('pricing') }}">See pricing</a>
            </div>
        </div>
    </div>
</section>
@endsection
