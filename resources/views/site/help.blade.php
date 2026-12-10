@extends('site.layout', ['title' => 'Help', 'description' => 'Getting started with QsoundsXpro: the sequencer, stems, looper, recorder and your account.'])
@section('content')
@php
    $guides = [
        ['start', 'Getting started', [
            'Install the app on your phone, tablet or computer from the <a href="' . route('downloads') . '">downloads page</a>. You can use the metronome, sequencer, grooves, looper and recorder straight away, without an account.',
            'To sync your patterns and separate songs, sign in from the Account tab with Google, Apple or your e-mail. The same account works on every device.',
            'Choose a look under Account › Appearance: ten themes, including Apple light and dark. If the motion is too much, set Motion to Fast or Off.',
        ]],
        ['sequencer', 'Building a groove in the sequencer', [
            'Pick a track (kick, snare, hi-hat…) from the row of tabs and tap steps to turn them on. Tap again to cycle the velocity: ghost, normal, accent.',
            'Switch the mode to Repeat, Chance or Pitch to edit those for each step instead. Chance makes a step play only some of the time, for grooves that breathe.',
            'Use the bottom bar for time signature, length, swing and the 12 pattern slots. Randomize gives you a starting idea; undo brings back the last one.',
            'Tap ✨ to describe a groove in words and let the AI write it into the grid (needs an internet connection and an account).',
        ]],
        ['stems', 'Separating a song into stems', [
            'Open Stems, choose a song file you own, and send it. Separation runs on the Qsounds server and takes a few minutes; you can keep practising and the app tells you when it is ready.',
            'Each stem (drums, bass, vocals, other) gets its own mute, solo and level. Drag across the timeline to set an A–B loop and change the speed without changing the pitch.',
            'The song\'s tempo and key are detected for you, so the click and the sequencer can follow along.',
        ]],
        ['practice', 'Practising with the looper and tempo trainer', [
            'In Practice, set a start and end tempo and how often to step up. The click climbs while you play and stops at your goal.',
            'Gap training drops the click for a bar or more, then brings it back, so you can hear whether you kept the time.',
            'Your practice time is logged per day, so you can see how much you put in this week.',
        ]],
        ['recorder', 'Recording and the timing report', [
            'In Record, press the red button and play along with the click. Each take is kept on the device.',
            'Select part of the waveform to cut, copy, silence, fade, amplify or reverse it. Undo and redo work on every edit.',
            'Open the timing report to see how early or late each hit was, how even your time is, and a score for the take. The AI coach can turn the report into three things to work on.',
        ]],
        ['account', 'Your account and password', [
            'Forgot your password? Ask for a code on the <a href="' . route('password.request') . '">reset page</a> or in the app. The 6-digit code works in both and lasts 15 minutes.',
            'On <a href="' . route('account') . '">your account page</a> you can change your details and password, and sign out a phone or computer you no longer use.',
        ]],
    ];
@endphp
<section class="page-head">
    <div class="bg-grid"></div>
    <div class="wrap reveal" style="position: relative">
        <span class="kicker">Help</span>
        <h1>Getting the most from QsoundsXpro</h1>
        <p class="lead" style="max-width: 680px">Short guides to each part of the app. Still stuck? <a href="{{ route('contact') }}">Write to us</a>.</p>
    </div>
</section>
<section style="padding-top: 0">
    <div class="wrap split aside">
        <div>
            @foreach ($guides as [$id, $title, $paras])
                <div class="prose reveal" id="{{ $id }}" style="margin-bottom: 40px">
                    <h2 style="margin-top: 0">{{ $title }}</h2>
                    @foreach ($paras as $p)<p>{!! $p !!}</p>@endforeach
                </div>
            @endforeach
        </div>
        <aside>
            <div class="card" style="position: sticky; top: 90px">
                <div class="mono dim" style="margin-bottom: 10px">On this page</div>
                @foreach ($guides as [$id, $title])
                    <a href="#{{ $id }}" style="display: block; color: var(--muted); text-decoration: none; padding: 6px 0; font-size: 14px">{{ $title }}</a>
                @endforeach
            </div>
        </aside>
    </div>
</section>
@endsection
