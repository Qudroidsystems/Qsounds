{{-- Questions as fold-out rows: $faq = [[question, answer], …] --}}
<div class="faq">
    @foreach ($faq as [$q, $a])
        <details @if ($loop->first) open @endif><summary>{{ $q }}</summary><p>{{ $a }}</p></details>
    @endforeach
</div>
