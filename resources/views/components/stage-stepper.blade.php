@props([
    'stages' => [],
])

<div class="od-stepper">
    @foreach($stages as $index => $stage)
        @php
            $stateClass = match($stage['status'] ?? 'not_started') {
                'completed', 'approved' => 'is-completed',
                'in_progress', 'under_review' => 'is-active',
                default => '',
            };
        @endphp
        <div class="od-step {{ $stateClass }}">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="od-step-index">{{ $index + 1 }}</span>
                <x-status-badge :status="$stage['status'] ?? 'not_started'" />
            </div>
            <div class="fw-semibold small">{{ $stage['label'] }}</div>
            <div class="text-muted mt-1" style="font-size: 0.75rem;">
                Progress: <strong class="tabular-nums">{{ $stage['progress'] ?? 0 }}%</strong>
                @if(!empty($stage['date_label']))
                    &middot; {{ $stage['date_label'] }}
                @endif
            </div>
        </div>
    @endforeach
</div>
