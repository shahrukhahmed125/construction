@props([
    'approvedLeft' => 0,
    'approvedWidth' => 50,
    'actualLeft' => 0,
    'actualWidth' => 50,
    'delayed' => false,
    'completed' => false,
])

<div class="od-timeline-track" title="Top bar: Approved schedule | Bottom bar: Actual / Forecast">
    <div class="od-timeline-approved" style="left: {{ $approvedLeft }}%; width: {{ $approvedWidth }}%;"></div>
    <div class="od-timeline-actual {{ $delayed ? 'is-delayed' : ($completed ? 'is-completed' : '') }}"
         style="left: {{ $actualLeft }}%; width: {{ $actualWidth }}%;"></div>
</div>
