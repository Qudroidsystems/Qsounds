{{-- One button per app store or installer (config/site.php stores); "Coming soon" when a link is not set yet. --}}
<div class="os-buttons">
    @foreach (config('site.stores') as $os => $s)
        @if ($s['url'])
            <a @class(['os-btn', 'main' => $loop->first]) href="{{ $s['url'] }}" rel="noopener">@include('site.partials.os-icon', ['os' => $os])<span><span class="os">{{ $s['name'] }}</span><span class="sub">{{ $s['store'] }}</span></span></a>
        @else
            <span class="os-btn soon">@include('site.partials.os-icon', ['os' => $os])<span><span class="os">{{ $s['name'] }}</span><span class="sub">Coming soon</span></span></span>
        @endif
    @endforeach
</div>
