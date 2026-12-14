@php [$pc, $pl] = match ($s->status) { 'done' => ['pill-green', 'READY'], 'failed' => ['pill-red', 'FAILED'], 'running' => ['pill-amber', 'WORKING'], default => ['pill-amber', 'QUEUED'] }; @endphp
<span class="pill {{ $pc }}">{{ $pl }}</span>
