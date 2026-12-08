@props([
    'title' => null,
    'subtitle' => null,
    'noPadding' => false,
])

<div {{ $attributes->merge(['class' => 'od-card']) }}>
    @if($title || isset($actions))
        <div class="od-card-header">
            <div>
                @if($title)
                    <h2 class="od-card-title">{{ $title }}</h2>
                @endif
                @if($subtitle)
                    <div class="text-muted small">{{ $subtitle }}</div>
                @endif
            </div>
            @if(isset($actions))
                <div class="d-flex align-items-center gap-2">
                    {{ $actions }}
                </div>
            @endif
        </div>
    @endif
    <div class="{{ $noPadding ? '' : 'od-card-body' }}">
        {{ $slot }}
    </div>
</div>
