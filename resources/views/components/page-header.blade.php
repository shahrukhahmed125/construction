@props([
    'title',
    'subtitle' => null,
    'pretitle' => null,
    'count' => null,
    'breadcrumbs' => [],
])

@php
    $routeTone = match (true) {
        request()->routeIs('dashboard') => 'primary',
        request()->routeIs('projects.*', 'users.*') => 'indigo',
        request()->routeIs('profile.*') => 'coral',
        request()->routeIs('sites.*', 'utilizations.*') => 'teal',
        request()->routeIs('daily-logs.*', 'reports.*') => 'cyan',
        request()->routeIs('media.*') => 'purple',
        request()->routeIs('stages.*') => 'violet',
        request()->routeIs('timelines.*') => 'blue',
        request()->routeIs('requests.*') => 'amber',
        request()->routeIs('demands.*') => 'green',
        default => null,
    };

    if ($routeTone) {
        $pageTone = $routeTone;
    } else {
        $headerTitle = strtolower((string) $title);
        $pageTone = match (true) {
            str_contains($headerTitle, 'dashboard') => 'primary',
            str_contains($headerTitle, 'project') => 'indigo',
            str_contains($headerTitle, 'site request') => 'amber',
            str_contains($headerTitle, 'demand') => 'green',
            str_contains($headerTitle, 'utilization') => 'teal',
            str_contains($headerTitle, 'timeline') => 'blue',
            str_contains($headerTitle, 'stage') => 'violet',
            str_contains($headerTitle, 'media') => 'purple',
            str_contains($headerTitle, 'daily') => 'cyan',
            str_contains($headerTitle, 'report') => 'cyan',
            str_contains($headerTitle, 'profile') => 'coral',
            str_contains($headerTitle, 'user') => 'indigo',
            str_contains($headerTitle, 'site') => 'teal',
            default => 'primary',
        };
    }
@endphp

<div class="od-page-header tone-{{ $pageTone }}">
    <div class="od-page-header-copy">
        @if($pretitle)
            <span class="od-page-eyebrow">{{ $pretitle }}</span>
        @endif
        @if(!empty($breadcrumbs))
            <nav aria-label="breadcrumb" class="od-breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('dashboard') }}" class="text-decoration-none text-muted">Home</a>
                    </li>
                    @foreach($breadcrumbs as $crumb)
                        @if(!$loop->last && !empty($crumb['url']))
                            <li class="breadcrumb-item">
                                <a href="{{ $crumb['url'] }}" class="text-decoration-none text-muted">{{ $crumb['label'] }}</a>
                            </li>
                        @else
                            <li class="breadcrumb-item active fw-medium" aria-current="page">{{ $crumb['label'] }}</li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
        <div class="od-page-title-row">
            <h1 class="od-page-title">{{ $title }}</h1>
            @if(!is_null($count))
                <span class="od-badge od-badge-primary tabular-nums">{{ $count }}</span>
            @endif
        </div>
        @if($subtitle)
            <p class="od-page-subtitle">{{ $subtitle }}</p>
        @endif
    </div>

    @if(isset($actions))
        <div class="od-page-header-actions d-flex flex-wrap align-items-center gap-2 d-print-none">
            {{ $actions }}
        </div>
    @endif
</div>
