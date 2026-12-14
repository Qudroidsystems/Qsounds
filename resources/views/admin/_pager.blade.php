@if ($p->hasPages())
    <div class="row" style="justify-content: space-between; align-items: center">
        <span class="dim mono" style="font-size: 13px">{{ $p->firstItem() }}–{{ $p->lastItem() }} of {{ number_format($p->total()) }}</span>
        <span class="row" style="gap: 8px">
            @if ($p->previousPageUrl())<a class="btn btn-line btn-sm" href="{{ $p->previousPageUrl() }}">← Newer</a>@endif
            @if ($p->nextPageUrl())<a class="btn btn-line btn-sm" href="{{ $p->nextPageUrl() }}">Older →</a>@endif
        </span>
    </div>
@endif
