@extends('site.layout', ['title' => 'Pricing', 'description' => 'QsoundsXpro is free to start. Pro adds stem separation, AI help and sync across your devices.'])
@section('content')
@php $cur = config('site.currency'); @endphp
<section class="hero center page-head">
    <div class="bg-grid"></div><div class="bg-light"></div>
    <div class="wrap reveal" style="position: relative">
        <span class="kicker">Pricing</span>
        <h1>Practise free. Go Pro for the band.</h1>
        <p class="lead" style="max-width: 680px">Everything that runs on the device is free, with no account and no time limit. Pro adds the things that need our server: pulling songs apart, AI help and sync.</p>
    </div>
</section>

<section style="padding-top: 0">
    <div class="wrap">
        <div class="grid3">
            @foreach ($plans as $key => $p)
                <div @class(['card plan reveal', 'featured' => $p['featured'] ?? false]) style="--d: {{ $loop->index * .08 }}s; padding: 28px">
                    @if ($p['featured'] ?? false)<span class="tag">MOST POPULAR</span>@endif
                    <div><h3 style="margin: 0; font-size: 20px">{{ $p['name'] }}</h3><p class="muted" style="margin: 6px 0 0; font-size: 14.5px">{{ $p['what'] }}</p></div>
                    <div class="price">
                        @if ($p['price'] === null) Let's talk
                        @elseif ($p['price'] === 0) {{ $cur }}0 <small>{{ $p['per'] }}</small>
                        @else {{ $cur }}{{ number_format($p['price']) }} <small>/ {{ $p['per'] }}</small>
                        @endif
                    </div>
                    @if (!empty($p['yearly']))<div class="dim" style="font-size: 13px; margin-top: -8px">or {{ $cur }}{{ number_format($p['yearly']) }} a year</div>@endif
                    <ul>@foreach ($p['items'] as $item)<li>{{ $item }}</li>@endforeach</ul>
                    @if ($key === 'free')
                        <a class="btn btn-line" href="{{ route('downloads') }}">Get the app</a>
                    @elseif ($p['price'] === null)
                        <a class="btn btn-line" href="{{ route('contact', ['topic' => 'school']) }}">Contact us</a>
                    @else
                        <a class="btn btn-gold" href="{{ auth()->check() ? route('downloads') : route('register') }}">{{ auth()->check() ? 'Upgrade in the app' : 'Create an account' }}</a>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>

<section id="faq" style="padding-top: 20px">
    <div class="wrap" style="max-width: 900px">
        <div class="section-head reveal"><span class="kicker">Questions</span><h2>About paying</h2></div>
        <div class="reveal">
        @include('site.partials.faq', ['faq' => [
            ['Do I need Pro to practise?', 'No. Metronome, tempo trainer, sequencer, groove library, looper, arranger and recorder are free and work offline.'],
            ['How do I pay?', 'Upgrade inside the app with your card, bank transfer or USSD through Paystack. Your Pro plan then works on every device you sign in to.'],
            ['Can I cancel?', 'Yes, any time. You keep Pro until the end of the period you paid for, and your stems and patterns stay in your account.'],
            ['Is there a price for schools and church bands?', 'Yes. Tell us how many players you have and we will set it up with one invoice.'],
        ]])
        </div>
    </div>
</section>
@endsection
