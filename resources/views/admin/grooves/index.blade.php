@extends('admin.layout', ['title' => 'Groove library'])
@section('admin')
<div class="row" style="justify-content: space-between; align-items: flex-end">
    <div>
        <span class="kicker">Admin</span>
        <h1 style="margin-bottom: 6px">Groove library</h1>
        <p class="muted" style="margin: 0">What the apps download. Unpublished grooves stay hidden.</p>
    </div>
    <a class="btn btn-gold" href="{{ route('admin.grooves.create') }}">Add a groove</a>
</div>

<form class="search" method="get">
    <input name="q" value="{{ $q }}" placeholder="Name or genre" aria-label="Search grooves">
    <button class="btn btn-line">Search</button>
</form>

<div class="table"><table>
    <tr><th>Groove</th><th>Genre</th><th>Level</th><th>BPM</th><th></th></tr>
    @forelse ($grooves as $g)
        <tr>
            <td><a href="{{ route('admin.grooves.edit', $g) }}">{{ $g->name }}</a></td>
            <td class="dim">{{ $g->genre }}</td>
            <td class="dim">{{ ucfirst($g->difficulty) }}</td>
            <td class="dim">{{ $g->bpm }} <span style="font-size: 12px">({{ $g->bpm_min }}–{{ $g->bpm_max }})</span></td>
            <td style="text-align: right">@unless ($g->is_published)<span class="pill pill-red">HIDDEN</span>@endunless</td>
        </tr>
    @empty
        <tr><td colspan="5" class="dim">No grooves match.</td></tr>
    @endforelse
</table></div>
@include('admin._pager', ['p' => $grooves])
@endsection
