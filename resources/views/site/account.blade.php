@extends('site.layout', ['title' => 'My account'])
@section('content')
<section class="wrap side">
    <nav>
        <a href="#details" class="on">Your details</a>
        <a href="#password">Password</a>
        <a href="#devices">Signed-in devices</a>
        <a href="#stems">Songs and stems</a>
    </nav>
    <main>
        <div>
            <span class="kicker">My account</span>
            <h1 style="margin-bottom: 6px">Hello, {{ \Illuminate\Support\Str::of($me->name)->before(' ') }}</h1>
            <p class="muted" style="margin: 0">Signed in as {{ $me->email }}@if ($social) · linked with {{ collect($social)->map(fn ($p) => ucfirst($p))->join(' and ') }}@endif</p>
        </div>

        <div class="stats">
            <div class="stat"><span class="dim mono">Patterns synced</span><b>{{ number_format($patterns) }}</b></div>
            <div class="stat"><span class="dim mono">Songs separated</span><b>{{ $separations->where('status', 'done')->count() }}</b></div>
            <div class="stat"><span class="dim mono">Devices</span><b>{{ $devices->count() }}</b></div>
        </div>

        <form class="card" id="details" method="post" action="{{ route('account.update') }}">
            @csrf @method('put')
            <h2 style="font-size: 22px">Your details</h2>
            <div class="grid2" style="gap: 0 16px">
                <div class="field"><label for="name">Name</label><input id="name" name="name" value="{{ old('name', $me->name) }}" required maxlength="120"></div>
                <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" value="{{ old('email', $me->email) }}" required maxlength="191"></div>
            </div>
            <div class="field" style="max-width: 360px"><label for="phone_number">Phone <span class="dim">(optional)</span></label><input id="phone_number" name="phone_number" value="{{ old('phone_number', $me->phone_number) }}" maxlength="30"></div>
            <button class="btn btn-gold">Save</button>
        </form>

        <form class="card" id="password" method="post" action="{{ route('account.password') }}">
            @csrf @method('put')
            <h2 style="font-size: 22px">Password</h2>
            @if ($me->must_change_password)<p class="muted">Your account has a temporary password. Choose your own to carry on.</p>@endif
            <div class="grid2" style="gap: 0 16px">
                @unless ($me->must_change_password)
                    <div class="field"><label for="current_password">Current password</label><input id="current_password" name="current_password" type="password" autocomplete="current-password"></div>
                @endunless
                <div class="field"><label for="new_password">New password</label><input id="new_password" name="password" type="password" required minlength="8" autocomplete="new-password"></div>
                <div class="field"><label for="password_confirmation">New password again</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
            </div>
            <button class="btn btn-gold">Change password</button>
        </form>

        <div class="card" id="devices">
            <h2 style="font-size: 22px">Signed-in devices</h2>
            <p class="muted" style="margin-top: 0">The apps signed in to your account. Sign out one you no longer use or have lost.</p>
            @if ($devices->isEmpty())
                <p class="dim" style="margin: 0">No apps signed in yet. <a href="{{ route('downloads') }}">Get the app</a> and sign in with {{ $me->email }}.</p>
            @else
                <div class="table"><table>
                    <tr><th>Device</th><th>Last used</th><th></th></tr>
                    @foreach ($devices as $d)
                        <tr>
                            <td>{{ $d->name }}</td>
                            <td class="dim">{{ $d->last_used_at ? $d->last_used_at->diffForHumans() : 'Not yet' }}</td>
                            <td style="text-align: right"><form method="post" action="{{ route('account.device', $d->id) }}">@csrf @method('delete')<button class="btn btn-red btn-sm">Sign out</button></form></td>
                        </tr>
                    @endforeach
                </table></div>
            @endif
        </div>

        <div class="card" id="stems">
            <h2 style="font-size: 22px">Songs and stems</h2>
            @if ($separations->isEmpty())
                <p class="dim" style="margin: 0">Songs you separate in the app show up here.</p>
            @else
                <div class="table"><table>
                    <tr><th>Song</th><th>Tempo · key</th><th>Status</th><th>Added</th></tr>
                    @foreach ($separations as $s)
                        <tr>
                            <td>{{ $s->title }}</td>
                            <td class="dim">{{ $s->bpm ? round($s->bpm) . ' BPM' : '—' }}{{ $s->song_key ? ' · ' . $s->song_key : '' }}</td>
                            @php [$pc, $pl] = match ($s->status) { 'done' => ['pill-green', 'READY'], 'failed' => ['pill-red', 'FAILED'], default => ['pill-amber', 'WORKING'] }; @endphp
                            <td><span class="pill {{ $pc }}">{{ $pl }}</span></td>
                            <td class="dim">{{ $s->created_at?->format('j M Y') }}</td>
                        </tr>
                    @endforeach
                </table></div>
                <p class="dim" style="font-size: 13px; margin: 12px 0 0">Open the stems, loop and mix them in the app.</p>
            @endif
        </div>
    </main>
</section>
@endsection
