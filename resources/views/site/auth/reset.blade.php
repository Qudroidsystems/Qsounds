@extends('site.layout', ['title' => 'Choose a new password'])
@section('content')
<section class="wrap auth">
    <div class="card">
        <h1 style="font-size: 30px">Choose a new password</h1>
        <p class="muted">Enter the 6-digit code from the e-mail. It works for {{ \App\Services\Auth\ResetCodes::TTL_MINUTES }} minutes.</p>
        <form method="post" action="{{ route('password.update') }}">
            @csrf
            <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" value="{{ old('email', $email) }}" required></div>
            <div class="field"><label for="code">Code</label><input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" class="key" required autocomplete="one-time-code" @if ($email) autofocus @endif></div>
            <div class="field"><label for="password">New password</label><input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"></div>
            <div class="field"><label for="password_confirmation">New password again</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
            <button class="btn btn-gold" style="width: 100%">Save the new password</button>
        </form>
        <p class="muted" style="font-size: 14px; margin-bottom: 0">No code? <a href="{{ route('password.request') }}">Send another</a></p>
    </div>
</section>
@endsection
