@extends('admin.layout', ['title' => $user->name])
@section('admin')
<div>
    <a href="{{ route('admin.users.index') }}" class="dim">← Players</a>
    <h1 style="margin: 6px 0">{{ $user->name }}
        @if ($user->isAdmin())<span class="pill pill-green">ADMIN</span>@endif
        @if ($user->is_disabled)<span class="pill pill-red">DISABLED</span>@endif
    </h1>
    <p class="muted" style="margin: 0">{{ $user->email }}@if ($user->phone_number) · {{ $user->phone_number }}@endif @if ($social) · linked with {{ collect($social)->map(fn ($p) => ucfirst($p))->join(' and ') }}@endif</p>
</div>

<div class="stats">
    <div class="stat"><span class="dim mono">Joined</span><b>{{ $user->created_at?->format('j M Y') }}</b></div>
    <div class="stat"><span class="dim mono">Last sign-in</span><b>{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</b></div>
    <div class="stat"><span class="dim mono">Songs · patterns</span><b>{{ $user->separations_count }} · {{ $user->patterns_count }}</b></div>
</div>

@unless (auth()->user()->is($user))
<div class="card">
    <h2 style="font-size: 22px">Account</h2>
    <div class="row" style="gap: 10px">
        @if ($user->is_disabled)
            <form method="post" action="{{ route('admin.users.enable', $user) }}">@csrf<button class="btn btn-gold btn-sm">Let them sign in again</button></form>
        @else
            <form method="post" action="{{ route('admin.users.disable', $user) }}" onsubmit="return confirm('Disable {{ $user->email }} and sign them out everywhere?')">@csrf<button class="btn btn-red btn-sm">Disable account</button></form>
        @endif
        <form method="post" action="{{ route('admin.users.temporary-password', $user) }}" onsubmit="return confirm('Replace their password with a temporary one?')">@csrf<button class="btn btn-line btn-sm">Give a temporary password</button></form>
        <form method="post" action="{{ route('admin.users.sign-out', $user) }}">@csrf<button class="btn btn-line btn-sm">Sign out of every app</button></form>
        <form method="post" action="{{ route('admin.users.admin', $user) }}" onsubmit="return confirm('{{ $user->isAdmin() ? 'Remove admin from' : 'Make' }} {{ $user->email }}{{ $user->isAdmin() ? '' : ' an admin' }}?')">@csrf<button class="btn btn-line btn-sm">{{ $user->isAdmin() ? 'Remove admin' : 'Make admin' }}</button></form>
    </div>
</div>
@endunless

<div class="card">
    <h2 style="font-size: 22px">Signed-in apps</h2>
    @if ($devices->isEmpty())
        <p class="dim" style="margin: 0">No apps signed in.</p>
    @else
        <div class="table"><table>
            <tr><th>Device</th><th>Last used</th></tr>
            @foreach ($devices as $d)
                <tr><td>{{ $d->name }}</td><td class="dim">{{ $d->last_used_at?->diffForHumans() ?? 'Not yet' }}</td></tr>
            @endforeach
        </table></div>
    @endif
</div>

<div class="card">
    <h2 style="font-size: 22px">Songs</h2>
    @if ($separations->isEmpty())
        <p class="dim" style="margin: 0">No songs sent.</p>
    @else
        <div class="table"><table>
            <tr><th>Song</th><th>Stems</th><th>Status</th><th>Sent</th></tr>
            @foreach ($separations as $s)
                <tr><td>{{ $s->title }}</td><td>{{ $s->stem_count }}</td><td>@include('admin._status', ['s' => $s])</td><td class="dim">{{ $s->created_at?->format('j M Y, H:i') }}</td></tr>
            @endforeach
        </table></div>
    @endif
</div>
@endsection
