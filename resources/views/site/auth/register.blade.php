@extends('site.layout', ['title' => 'Create an account'])
@section('content')
<section class="wrap auth">
    <div class="card">
        <h1 style="font-size: 30px">Create your account</h1>
        <p class="muted" style="margin-top: -4px">One account for QsoundsXpro on every device.</p>
        <form method="post" action="{{ route('register') }}">
            @csrf
            <div class="field"><label for="name">Your name</label><input id="name" name="name" value="{{ old('name') }}" required maxlength="120" autofocus autocomplete="name"></div>
            <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"></div>
            <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"><span class="dim" style="font-size: 12.5px">At least 8 characters, with letters and numbers.</span></div>
            <div class="field"><label for="password_confirmation">Password again</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
            <label style="display: flex; gap: 8px; align-items: flex-start; margin-bottom: 14px"><input type="checkbox" name="terms" value="1" style="min-height: 0; margin-top: 3px" @checked(old('terms'))> <span>I agree to the <a href="{{ route('privacy') }}" target="_blank">privacy policy</a> and will only separate songs I have the right to use.</span></label>
            <button class="btn btn-gold" style="width: 100%">Create account</button>
        </form>
        <p class="muted" style="font-size: 14px; margin-bottom: 0">Already have one? <a href="{{ route('login') }}">Sign in</a>. You can also sign up in the app with Google or Apple.</p>
    </div>
</section>
@endsection
