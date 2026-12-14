@extends('admin.layout', ['title' => $groove->exists ? $groove->name : 'New groove'])
@section('admin')
<div>
    <a href="{{ route('admin.grooves.index') }}" class="dim">← Groove library</a>
    <h1 style="margin: 6px 0">{{ $groove->exists ? $groove->name : 'New groove' }}</h1>
    @if ($groove->exists)<p class="muted mono" style="margin: 0; font-size: 13px">{{ $groove->slug }} · updated {{ $groove->updated_at?->diffForHumans() }}</p>@endif
</div>

<form class="card" method="post" action="{{ $groove->exists ? route('admin.grooves.update', $groove) : route('admin.grooves.store') }}">
    @csrf @if ($groove->exists) @method('put') @endif
    <div class="grid2" style="gap: 0 16px">
        <div class="field"><label for="name">Name</label><input id="name" name="name" value="{{ old('name', $groove->name) }}" required maxlength="120"></div>
        <div class="field"><label for="genre">Genre</label><input id="genre" name="genre" value="{{ old('genre', $groove->genre) }}" required maxlength="60"></div>
        <div class="field"><label for="difficulty">Level</label>
            <select id="difficulty" name="difficulty">@foreach (\App\Models\Groove::LEVELS as $l)<option value="{{ $l }}" @selected(old('difficulty', $groove->difficulty) === $l)>{{ ucfirst($l) }}</option>@endforeach</select>
        </div>
        <div class="field"><label for="sort">Order in its genre</label><input id="sort" name="sort" type="number" min="0" value="{{ old('sort', $groove->sort) }}"></div>
        <div class="field"><label for="bpm">Tempo (BPM)</label><input id="bpm" name="bpm" type="number" min="30" max="300" value="{{ old('bpm', $groove->bpm) }}" required></div>
        <div class="field"><label>Tempo range</label><div class="row" style="gap: 8px; flex-wrap: nowrap"><input name="bpm_min" type="number" min="30" max="300" value="{{ old('bpm_min', $groove->bpm_min) }}" required aria-label="Slowest" style="min-width: 0; flex: 1"><input name="bpm_max" type="number" min="30" max="300" value="{{ old('bpm_max', $groove->bpm_max) }}" required aria-label="Fastest" style="min-width: 0; flex: 1"></div></div>
    </div>
    <div class="field"><label for="notes">How to play it</label><textarea id="notes" name="notes" rows="4" maxlength="2000">{{ old('notes', $groove->notes) }}</textarea></div>
    <div class="field"><label for="pattern_json">Pattern (JSON, as the app exports it)</label><textarea id="pattern_json" name="pattern_json" rows="12" class="mono" style="font-size: 13px" spellcheck="false">{{ old('pattern_json', json_encode($groove->pattern, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) }}</textarea></div>
    <label class="row" style="gap: 8px; align-items: center; margin-bottom: 18px"><input type="checkbox" name="is_published" value="1" style="min-height: 0" @checked(old('is_published', $groove->is_published))> Published (the apps download it)</label>
    <button class="btn btn-gold">{{ $groove->exists ? 'Save' : 'Add to the library' }}</button>
</form>

@if ($groove->exists)
    <form method="post" action="{{ route('admin.grooves.destroy', $groove) }}" onsubmit="return confirm('Delete “{{ addslashes($groove->name) }}” from the library? To only hide it, untick Published instead.')">
        @csrf @method('delete')<button class="btn btn-red btn-sm">Delete this groove</button>
    </form>
@endif
@endsection
