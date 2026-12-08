@props([
    'icon' => 'bi-inbox',
    'title' => 'No records found',
    'description' => 'Try adjusting your filters or create a new record.',
])

<div class="od-empty-state">
    <div class="od-empty-icon">
        <i class="bi {{ $icon }}"></i>
    </div>
    <h3 class="h6 fw-semibold mb-1">{{ $title }}</h3>
    <p class="text-muted small mb-3 mx-auto" style="max-width: 380px;">{{ $description }}</p>
    @if(isset($action))
        <div>{{ $action }}</div>
    @endif
</div>
