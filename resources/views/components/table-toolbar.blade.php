@props([
    'tableSelector',
    'searchPlaceholder' => 'Search records...',
    'summary' => null,
])

<div class="od-table-toolbar p-3 border-bottom d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-2"
     data-table-filter="{{ $tableSelector }}">
    <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
        <div class="od-toolbar-search position-relative" style="min-width: 240px; flex: 1 1 240px; max-width: 340px;">
            <i class="bi bi-search position-absolute top-50 translate-middle-y" style="left: 0.8rem;"></i>
            <input type="search" class="form-control form-control-sm ps-4" placeholder="{{ $searchPlaceholder }}" data-filter-search>
        </div>
        {{ $filters ?? '' }}
        <button type="button" class="btn btn-sm btn-light border" data-filter-reset>
            <i class="bi bi-arrow-counterclockwise"></i> Reset
        </button>
    </div>
    <div class="text-muted small tabular-nums fw-medium" data-filter-count>
        {{ $summary ?? '' }}
    </div>
</div>
