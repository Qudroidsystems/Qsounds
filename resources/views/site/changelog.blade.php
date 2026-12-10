@extends('site.layout', ['title' => "What's new", 'description' => 'Release notes for QsoundsXpro.'])
@section('content')
<section class="page-head">
    <div class="bg-grid"></div>
    <div class="wrap reveal" style="position: relative">
        <span class="kicker">Release notes</span>
        <h1>What's new</h1>
        <p class="lead" style="max-width: 680px">Every version of QsoundsXpro and what changed in it. The apps update through the App Store, Google Play or by themselves on the computer.</p>
    </div>
</section>
<section style="padding-top: 0">
    <div class="wrap">
        @foreach ($releases as [$version, $date, $title, $lines])
            <div class="log reveal">
                <div><div class="v">v{{ $version }}</div><div class="dim" style="font-size: 13px; margin-top: 4px">{{ \Illuminate\Support\Carbon::parse($date)->format('j M Y') }}</div></div>
                <div><h3 style="margin: 0; font-size: 20px">{{ $title }}</h3><ul>@foreach ($lines as $l)<li>{{ $l }}</li>@endforeach</ul></div>
            </div>
        @endforeach
    </div>
</section>
@endsection
