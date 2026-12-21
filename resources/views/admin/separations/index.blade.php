@extends('admin.layout', ['title' => 'Stem separation'])
@section('admin')
<div>
    <span class="kicker">Admin</span>
    <h1 style="margin-bottom: 6px">Stem separation</h1>
    <p class="muted" style="margin: 0">Every song players have sent to be split into stems, and songs split on their own computers and kept in the cloud.</p>
</div>

<div class="row" style="gap: 8px">
    @foreach (['' => 'All', 'working' => 'Working', 'done' => 'Ready', 'failed' => 'Failed'] as $k => $label)
        <a href="{{ route('admin.separations.index', array_filter(['status' => $k])) }}" @class(['chip', 'on' => (string) $status === $k])>{{ strtoupper($label) }}</a>
    @endforeach
</div>

<div class="table"><table>
    <tr><th>Song</th><th>Player</th><th>Split on</th><th>Stems</th><th>Status</th><th>Sent</th><th></th></tr>
    @forelse ($separations as $s)
        <tr>
            <td style="min-width: 220px">{{ $s->title }}@if ($s->status === 'failed' && $s->error)<div class="dim" style="font-size: 12px">{{ \Illuminate\Support\Str::limit($s->error, 90) }}</div>@endif</td>
            <td class="dim">@if ($s->user)<a href="{{ route('admin.users.show', $s->user) }}">{{ $s->user->email }}</a>@endif</td>
            <td class="dim">{{ ($s->origin ?? 'server') === 'device' ? 'Device' : 'Server' }}</td>
            <td>{{ $s->stem_count }}</td>
            <td>@include('admin._status', ['s' => $s])</td>
            <td class="dim" style="white-space: nowrap">{{ $s->created_at?->format('j M, H:i') }}</td>
            <td style="text-align: right; white-space: nowrap">
                @if ($s->status === 'failed' && ($s->origin ?? 'server') === 'server')
                    <form method="post" action="{{ route('admin.separations.retry', $s) }}" style="display: inline">@csrf<button class="btn btn-line btn-sm">Try again</button></form>
                @endif
                <form method="post" action="{{ route('admin.separations.destroy', $s) }}" style="display: inline" onsubmit="return confirm('Delete this song and its stems?')">@csrf @method('delete')<button class="btn btn-red btn-sm">Delete</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="dim">No songs here.</td></tr>
    @endforelse
</table></div>
@include('admin._pager', ['p' => $separations])
@endsection
