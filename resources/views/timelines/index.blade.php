@extends('layouts.app')

@section('title', 'Phase Timelines')

@section('content')
<x-page-header
    pretitle="Planning & Workflow"
    title="Phase Timelines & Schedule Variance"
    subtitle="Compare approved baselines against actual execution and forecast completion dates across construction phases."
    :count="count($phases)"
    :breadcrumbs="[['label' => 'Phase Timelines']]"
>
    <x-slot:actions>
        @if(! auth()->user()->isSiteManager())
            <a href="{{ route('export.csv', 'timelines') }}" class="btn btn-light border">
                <i class="bi bi-download"></i> CSV
            </a>
        @endif
        @if(auth()->user()->canManageProjects())
            <a href="{{ route('timelines.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Add Phase
            </a>
        @endif
        <div class="d-flex flex-wrap align-items-center gap-3 small text-muted border rounded-3 px-3 py-2" style="background-color: var(--od-bg-surface);">
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-1 d-inline-block" style="width:14px;height:6px;background:#94a3b8;"></span> Approved</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-1 d-inline-block" style="width:14px;height:6px;background:var(--od-primary);"></span> On Track</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-1 d-inline-block" style="width:14px;height:6px;background:var(--od-danger);"></span> Delayed</span>
        </div>
    </x-slot:actions>
</x-page-header>

<x-card :noPadding="true">
    <x-table-toolbar tableSelector="#timelinesTable" searchPlaceholder="Search phase, site, variance reason..." :summary="count($phases) . ' phases'">
        <x-slot:filters>
            <select class="form-select form-select-sm w-auto" data-filter-select="status" data-od-select2 aria-label="Filter by timeline status">
                <option value="">All Statuses</option>
                <option value="on-track">On Track</option>
                <option value="delayed">Delayed</option>
                <option value="completed">Completed</option>
            </select>
        </x-slot:filters>
    </x-table-toolbar>

    <div class="od-table-wrap">
        <table id="timelinesTable" class="table od-table" data-sortable-table>
            <thead>
                <tr>
                    <th>Phase &amp; Site</th>
                    <th>Approved Schedule</th>
                    <th>Actual / Forecast</th>
                    <th style="min-width: 220px;">Visual Comparison</th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="4">Progress <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="5">Variance <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($phases as $phase)
                    <tr data-filter-row
                        data-status="{{ strtolower(str_replace(' ', '-', $phase['status'])) }}"
                        data-search="{{ $phase['phase_name'] }} {{ $phase['site_name'] }} {{ $phase['variance_reason'] ?? '' }}">
                        <td>
                            <div class="fw-semibold">{{ $phase['phase_name'] }}</div>
                            <div class="text-muted small">{{ $phase['site_name'] }}</div>
                            @if($phase['site_stage'])
                                <span class="od-badge od-badge-neutral" style="font-size: 0.65rem;">{{ $phase['site_stage']->label }}</span>
                            @endif
                        </td>
                        <td class="small text-nowrap">
                            <div>Start: <strong>{{ $phase['approved_start_date'] ?? '—' }}</strong></div>
                            <div>End: <strong>{{ $phase['approved_end_date'] ?? '—' }}</strong></div>
                        </td>
                        <td class="small text-nowrap">
                            <div>Actual Start: {{ $phase['actual_start_date'] ?? '—' }}</div>
                            <div>Forecast/End: <strong>{{ $phase['actual_end_date'] ?? $phase['forecast_end_date'] }}</strong></div>
                        </td>
                        <td>
                            <x-timeline-bar
                                :approvedLeft="$phase['approved_left']"
                                :approvedWidth="$phase['approved_width']"
                                :actualLeft="$phase['actual_left']"
                                :actualWidth="$phase['actual_width']"
                                :delayed="$phase['delay_days'] > 0"
                                :completed="$phase['status'] === 'completed'"
                            />
                            @if(!empty($phase['variance_reason']))
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">{{ $phase['variance_reason'] }}</div>
                            @endif
                        </td>
                        <td data-sort-value="{{ $phase['progress'] }}" class="tabular-nums fw-semibold">{{ $phase['progress'] }}%</td>
                        <td data-sort-value="{{ $phase['delay_days'] }}" class="tabular-nums text-nowrap">
                            @if($phase['delay_days'] > 0)
                                <span class="text-danger fw-bold">+{{ $phase['delay_days'] }} days</span>
                            @elseif($phase['delay_days'] < 0)
                                <span class="text-success fw-bold">{{ $phase['delay_days'] }} days</span>
                            @else
                                <span class="text-muted">0 days</span>
                            @endif
                        </td>
                        <td><x-status-badge :status="$phase['status']" /></td>
                        <td class="text-end text-nowrap od-actions-cell">
                            @if(auth()->user()->canManageProjects() || auth()->user()->canUpdatePhaseActuals() || auth()->user()->isManagement())
                                <a href="{{ route('timelines.edit', $phase['id']) }}" class="btn btn-sm btn-light border" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                            @endif
                            @if(auth()->user()->canManageProjects())
                                <form action="{{ route('timelines.destroy', $phase['id']) }}" method="post" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                        data-confirm="Delete phase timeline '{{ $phase['phase_name'] }}'?"
                                        data-confirm-title="Delete Phase" data-confirm-label="Delete" data-confirm-tone="danger"
                                        title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-empty-state icon="bi-calendar3-range" title="No phase timelines defined" description="Define phase schedules to track approved vs. forecast dates." />
                        </td>
                    </tr>
                @endforelse
                <tr data-filter-empty class="d-none">
                    <td colspan="8">
                        <x-empty-state icon="bi-search" title="No matching phases" description="Try adjusting your search or timeline status filter." />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</x-card>
@endsection
