@extends('site.layout', ['title' => 'Groove library', 'description' => 'The QsoundsXpro groove library: Afrobeat, highlife, jùjú, fuji, amapiano, gospel and more, ready to play along with.'])
@section('content')
@php
    // Rows shown in the little grid, top to bottom, with the voices that fold into each.
    $rows = [
        ['Cymbals', '#3BC9DB', ['hihat_closed', 'hihat_open', 'hihat_pedal', 'ride', 'ride_bell', 'crash', 'china', 'splash']],
        ['Snare', '#FF8A3D', ['snare', 'rimshot', 'cross_stick', 'side_stick', 'clap']],
        ['Toms & perc', '#E05AD8', ['tom_high', 'tom_mid', 'tom_floor', 'shaker', 'shekere', 'cowbell', 'tambourine', 'conga', 'talking_drum', 'perc']],
        ['Kick', '#7C5CFF', ['kick']],
    ];
@endphp
<section class="page-head">
    <div class="bg-grid"></div>
    <div class="wrap reveal" style="position: relative">
        <span class="kicker">Groove library</span>
        <h1>Grooves to play along with</h1>
        <p class="lead" style="max-width: 680px">Every groove opens in the app's sequencer, where you can slow it down, change the kit, mute a part to play it yourself, or make it your own.</p>
        @if ($genres->isNotEmpty())
            <div class="row" style="gap: 8px; margin-top: 22px">
                <a href="{{ route('grooves') }}" @class(['btn btn-sm', 'btn-gold' => !$genre, 'btn-line' => $genre])>All</a>
                @foreach ($genres as $g)
                    <a href="{{ route('grooves', ['genre' => $g]) }}" @class(['btn btn-sm', 'btn-gold' => $genre === $g, 'btn-line' => $genre !== $g])>{{ $g }}</a>
                @endforeach
            </div>
        @endif
    </div>
</section>
<section style="padding-top: 0">
    <div class="wrap">
        @if ($grooves->isEmpty())
            <div class="card" style="text-align: center; padding: 48px"><p class="muted" style="margin: 0">The library is being filled. Open the app to play the starter grooves that come with it.</p></div>
        @else
        <div class="grid3">
            @foreach ($grooves as $g)
                @php
                    $p = $g->pattern ?? [];
                    $steps = ($p['beats_per_bar'] ?? 4) * ($p['steps_per_beat'] ?? 4);
                    $steps = max(1, min(32, $steps));
                @endphp
                <div class="card feature reveal" style="--d: {{ ($loop->index % 3) * .06 }}s">
                    <div style="display: flex; justify-content: space-between; gap: 10px; align-items: baseline">
                        <h3 style="margin: 0">{{ $g->name }}</h3>
                        <span class="pill">{{ $g->bpm }} BPM</span>
                    </div>
                    <div class="dim" style="font-size: 13px; margin: 4px 0 14px">{{ $g->genre }} · {{ ucfirst($g->difficulty) }} · {{ $p['beats_per_bar'] ?? 4 }}/{{ $p['beat_unit'] ?? 4 }}</div>
                    <div class="seq" style="gap: 4px; margin-bottom: 14px">
                        @foreach ($rows as [$label, $color, $voices])
                            @php
                                $hits = [];
                                foreach ($voices as $v) foreach ($p['tracks'][$v] ?? [] as $h) { if (($h[0] ?? 99) < $steps) $hits[$h[0]] = max($hits[$h[0]] ?? 0, $h[1] ?? 96); }
                            @endphp
                            <div class="seq-row" style="--c: {{ $color }}; grid-template-columns: 70px repeat({{ $steps }}, minmax(0, 1fr)); gap: 3px"><span class="nm" style="font-size: 9px">{{ strtoupper($label) }}</span>@for ($s = 0; $s < $steps; $s++)<i @class(['on' => isset($hits[$s])]) @if (isset($hits[$s])) style="--h: {{ round($hits[$s] / 127 * 100) }}%" @endif></i>@endfor</div>
                        @endforeach
                    </div>
                    @if ($g->notes)<p style="font-size: 14px">{{ $g->notes }}</p>@endif
                    @if ($g->bpm_min && $g->bpm_max)<div class="mono dim" style="margin-top: 10px; font-size: 10.5px">Practise from {{ $g->bpm_min }} to {{ $g->bpm_max }} BPM</div>@endif
                </div>
            @endforeach
        </div>
        @endif
    </div>
</section>
@endsection
