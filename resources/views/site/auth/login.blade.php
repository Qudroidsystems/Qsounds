@extends('site.layout', ['title' => 'Sign in'])
@section('content')
<section class="wrap auth">
    <div class="card">
        <h1 style="font-size: 30px">Sign in</h1>
        <p class="muted" style="margin-top: -4px">Use the account you use in the app.</p>
        <form method="post" action="{{ route('login') }}">
            @csrf
            <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"></div>
            <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
            <label style="display: flex; gap: 8px; align-items: center; margin-bottom: 14px"><input type="checkbox" name="remember" style="min-height: 0"> Keep me signed in</label>
            <button class="btn btn-gold" style="width: 100%">Sign in</button>
        </form>
        <p class="muted" style="font-size: 14px">No account? <a href="{{ route('register') }}">Create one</a> · <a href="{{ route('password.request') }}">Forgot your password?</a></p>
        <p class="dim" style="font-size: 13px; margin-bottom: 0">Signed up in the app with Google or Apple? Your account has no password yet: ask for a reset code with the same e-mail to set one.</p>
    </div>
</section>
@endsection
