@extends('site.layout', ['title' => 'Contact us'])
@section('content')
@php $topics = ['question' => 'A question before I start', 'help' => 'Help with the app or my account', 'bug' => 'Something is not working', 'idea' => 'An idea for the next version', 'school' => 'Schools, bands and churches']; @endphp
<section>
    <div class="wrap split">
        <div class="reveal">
            <span class="kicker">Contact</span>
            <h1>Talk to the Qsounds team</h1>
            <p class="lead">Questions, help with your account, something not working, or a groove you want in the library. We answer by e-mail, usually within a day.</p>
            <div class="card" style="margin-top: 24px">
                <div class="mono dim" style="margin-bottom: 10px">Faster answers</div>
                <p class="muted" style="margin: 0 0 10px">Many questions are already answered in the <a href="{{ route('help') }}">help guides</a>.</p>
                @if (config('site.whatsapp'))<p class="muted" style="margin: 0">Or ask other players in our <a href="{{ config('site.whatsapp') }}" rel="noopener" target="_blank">WhatsApp community</a>.</p>@endif
                @if (config('site.support_email'))<p class="muted" style="margin: 10px 0 0">E-mail: <a href="mailto:{{ config('site.support_email') }}">{{ config('site.support_email') }}</a></p>@endif
            </div>
        </div>
        <form class="card reveal" style="--d: .1s; padding: 28px" method="post" action="{{ route('contact.send') }}">
            @csrf
            <div style="position: absolute; left: -9999px" aria-hidden="true"><label>Leave this empty <input name="website" tabindex="-1" autocomplete="off"></label></div>
            <div class="grid2" style="gap: 0 16px">
                <div class="field"><label for="name">Your name</label><input id="name" name="name" value="{{ old('name', $me?->name) }}" required maxlength="120"></div>
                <div class="field"><label for="email">E-mail</label><input id="email" type="email" name="email" value="{{ old('email', $me?->email) }}" required maxlength="190"></div>
            </div>
            <div class="field"><label for="topic">About</label><select id="topic" name="topic">@foreach ($topics as $k => $t)<option value="{{ $k }}" @selected(old('topic', request('topic')) === $k)>{{ $t }}</option>@endforeach</select></div>
            <div class="field"><label for="subject">Subject</label><input id="subject" name="subject" value="{{ old('subject') }}" required maxlength="190"></div>
            <div class="field"><label for="message">Message</label><textarea id="message" name="message" required minlength="10" maxlength="5000" placeholder="If something is not working, say which device and version you use, and what you see.">{{ old('message') }}</textarea></div>
            <button class="btn btn-gold" style="width: 100%">Send message</button>
        </form>
    </div>
</section>
@endsection
