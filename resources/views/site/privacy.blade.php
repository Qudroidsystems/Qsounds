@extends('site.layout', ['title' => 'Privacy'])
@section('content')
<section class="page-head">
    <div class="wrap reveal">
        <span class="kicker">Privacy</span>
        <h1>Your music stays yours</h1>
        <p class="lead" style="max-width: 680px">What QsoundsXpro keeps, why, and how to remove it.</p>
    </div>
</section>
<section style="padding-top: 0">
    <div class="wrap prose">
        <h2>What stays on your device</h2>
        <p>Your patterns, practice log, recordings, imported samples and settings are stored on the device. Without an account, nothing leaves it.</p>
        <h2>What we keep when you sign in</h2>
        <p>Your name, e-mail address and, if you add it, phone number; the patterns you choose to sync; songs you send for separation and the stems made from them; and the devices you are signed in on, so you can sign them out. If you sign in with Google or Apple we keep the account identifier they give us, never your password.</p>
        <h2>Songs and stems</h2>
        <p>Songs you upload are used only to make your stems and are not shared, sold or used to train anything. Only send songs you own or have the right to use for practice. You can delete a separated song in the app at any time, which removes its files from our server.</p>
        <h2>AI features</h2>
        <p>When you use the AI groove generator or timing coach, the words you type or the numbers from your timing report are sent to our AI provider to produce the answer. No audio is sent.</p>
        <h2>Removing your account</h2>
        <p>Write to us from the e-mail on your account through the <a href="{{ route('contact') }}">contact page</a> and we will delete your account and everything stored with it.</p>
        <p class="dim">QsoundsXpro is developed by {{ config('site.developer') }}.</p>
    </div>
</section>
@endsection
