@extends('site.layout', ['title' => 'Forgot your password'])
@section('content')
<section class="wrap auth">
    <div class="card">
        <h1 style="font-size: 30px">Forgot your password?</h1>
        <p class="muted">Enter your account's e-mail and we will send a 6-digit code to set a new one.</p>
        <form method="post" action="{{ route('password.email') }}">
            @csrf
            <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus></div>
            <button class="btn btn-gold" style="width: 100%">Send the code</button>
        </form>
        <p class="muted" style="font-size: 14px; margin-bottom: 0">Already have a code? <a href="{{ route('password.reset') }}">Enter it here</a> · <a href="{{ route('login') }}">Back to sign in</a></p>
    </div>
</section>
@endsection
