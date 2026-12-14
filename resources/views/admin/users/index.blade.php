@extends('admin.layout', ['title' => 'Players'])
@section('admin')
<div>
    <span class="kicker">Admin</span>
    <h1 style="margin-bottom: 6px">Players</h1>
    <p class="muted" style="margin: 0">Everyone with a Qsounds account.</p>
</div>

<form class="search" method="get">
    <input name="q" value="{{ $q }}" placeholder="Name or e-mail" aria-label="Search players">
    <select name="show" aria-label="Show">
        <option value="">Everyone</option>
        <option value="admins" @selected(request('show') === 'admins')>Admins</option>
        <option value="disabled" @selected(request('show') === 'disabled')>Disabled</option>
    </select>
    <button class="btn btn-line">Search</button>
</form>

<div class="table"><table>
    <tr><th>Name</th><th>E-mail</th><th>Songs</th><th>Patterns</th><th>Last sign-in</th><th></th></tr>
    @forelse ($users as $u)
        <tr>
            <td><a href="{{ route('admin.users.show', $u) }}">{{ $u->name }}</a></td>
            <td class="dim">{{ $u->email }}</td>
            <td>{{ $u->separations_count }}</td>
            <td>{{ $u->patterns_count }}</td>
            <td class="dim">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
            <td style="text-align: right">
                @if ($u->isAdmin())<span class="pill pill-green">ADMIN</span>@endif
                @if ($u->is_disabled)<span class="pill pill-red">DISABLED</span>@endif
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="dim">Nobody matches.</td></tr>
    @endforelse
</table></div>
@include('admin._pager', ['p' => $users])
@endsection
