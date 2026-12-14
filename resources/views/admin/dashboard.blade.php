@extends('admin.layout', ['title' => 'Dashboard'])
@section('admin')
<div>
    <span class="kicker">Admin</span>
    <h1 style="margin-bottom: 6px">Dashboard</h1>
    <p class="muted" style="margin: 0">How Qsounds is doing right now.</p>
</div>

<div class="stats">
    @foreach ($stats as $label => $n)
        <div class="stat"><span class="dim mono">{{ $label }}</span><b>{{ number_format($n) }}</b></div>
    @endforeach
</div>

<div class="card">
    <div class="row" style="justify-content: space-between; align-items: baseline"><h2 style="font-size: 22px; margin: 0">Newest players</h2><a href="{{ route('admin.users.index') }}">All players →</a></div>
    <div class="table" style="margin-top: 14px"><table>
        <tr><th>Name</th><th>E-mail</th><th>Joined</th></tr>
        @forelse ($users as $u)
            <tr><td><a href="{{ route('admin.users.show', $u) }}">{{ $u->name }}</a></td><td class="dim">{{ $u->email }}</td><td class="dim">{{ $u->created_at?->diffForHumans() }}</td></tr>
        @empty
            <tr><td colspan="3" class="dim">No players yet.</td></tr>
        @endforelse
    </table></div>
</div>

<div class="card">
    <div class="row" style="justify-content: space-between; align-items: baseline"><h2 style="font-size: 22px; margin: 0">Latest songs</h2><a href="{{ route('admin.separations.index') }}">All songs →</a></div>
    <div class="table" style="margin-top: 14px"><table>
        <tr><th>Song</th><th>Player</th><th>Status</th><th>Sent</th></tr>
        @forelse ($separations as $s)
            <tr><td>{{ $s->title }}</td><td class="dim">{{ $s->user?->email }}</td><td>@include('admin._status', ['s' => $s])</td><td class="dim">{{ $s->created_at?->diffForHumans() }}</td></tr>
        @empty
            <tr><td colspan="4" class="dim">No songs sent yet.</td></tr>
        @endforelse
    </table></div>
</div>
@endsection
