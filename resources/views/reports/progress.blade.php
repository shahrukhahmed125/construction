@extends('layouts.app')

@section('title', 'Stage Progress Report')

@section('content')
<x-page-header
    pretitle="Analytics & Access"
    title="Stage Progress Report"
    subtitle="Track stage-level progress, durations, and delay alerts across all sites."
    :breadcrumbs="[['label' => 'Progress Report']]"
>
    <x-slot:actions>
        <a href="{{ route('export.csv', 'progress') }}" class="btn btn-light border">
            <i class="bi bi-download"></i> CSV
        </a>
        <button type="button" class="btn btn-light border" onclick="window.print()">
            <i class="bi bi-printer"></i> Print
        </button>
    </x-slot:actions>
</x-page-header>

{{-- Filter Bar --}}
<x-card class="mb-4">
    <form class="row g-3 align-items-end" method="get" action="{{ route('reports.progress') }}">
        <div class="col-12 col-md-4">
            <label class="form-label">Construction Site</label>
            @php $selSiteId = request('site_id'); $selSite = $selSiteId ? collect($sites)->firstWhere('id', (int) $selSiteId) : null; @endphp
            <select name="site_id" class="form-select" data-remote="sites">
                <option value="">All Sites</option>
                @if($selSite)
                    <option value="{{ $selSite['id'] }}" selected>{{ $selSite['code'] }} — {{ $selSite['name'] }}</option>
                @endif
            </select>
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <option value="on-track" @selected(request('status') === 'on-track')>On Track</option>
                <option value="delayed" @selected(request('status') === 'delayed')>Delayed</option>
                <option value="completed" @selected(request('status') === 'completed')>Completed</option>
            </select>
        </div>
        <div class="col-12 col-md-4 d-grid">
            <button type="submit" class="btn btn-primary">Apply Filters</button>
        </div>
    </form>
</x-card>

{{-- Summary Stats --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <x-stat-card label="Total Sites" :value="$summary['total_sites']" icon="bi-buildings" tone="primary" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="On Track" :value="$summary['on_track']" icon="bi-check-circle" tone="success" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Delayed" :value="$summary['delayed']" icon="bi-exclamation-triangle" tone="danger" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Completed" :value="$summary['completed']" icon="bi-trophy" tone="info" />
    </div>
</div>

@if($summary['total_delay_days'] > 0)
<div class="alert alert-warning d-flex align-items-center gap-2 mb-4">
    <i class="bi bi-exclamation-triangle-fill"></i>
    <span><strong>{{ $summary['total_delay_days'] }} total delay days</strong> across all sites. Review overdue stages and acknowledge delay reasons.</span>
</div>
@endif

{{-- Site Progress Table --}}
<x-card title="Site Stage Progress" :noPadding="true">
    <div class="od-table-wrap">
        <table class="table od-table" data-paginate>
            <thead>
                <tr>
                    <th>Site</th>
                    <th>Project</th>
                    <th>Overall Progress</th>
                    <th>Stages</th>
                    <th>Delays</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($siteData as $site)
                    <tr data-bs-toggle="collapse" data-bs-target="#site-{{ $site['site_id'] }}" style="cursor: pointer;">
                        <td>
                            <div class="fw-semibold">{{ $site['site_name'] }}</div>
                            <div class="text-muted small font-mono-code">{{ $site['site_code'] }}</div>
                        </td>
                        <td>
                            <div>{{ $site['project_name'] }}</div>
                            <div class="text-muted small font-mono-code">{{ $site['project_code'] }}</div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height: 8px; min-width: 80px;">
                                    <div class="progress-bar {{ $site['status'] === 'delayed' ? 'bg-danger' : ($site['status'] === 'completed' ? 'bg-success' : 'bg-primary') }}" style="width: {{ $site['overall_progress'] }}%"></div>
                                </div>
                                <span class="tabular-nums fw-semibold small">{{ $site['overall_progress'] }}%</span>
                            </div>
                        </td>
                        <td class="small">
                            <span class="text-success">{{ $site['completed_stages'] }} done</span> ·
                            <span class="text-primary">{{ $site['in_progress_stages'] }} active</span> ·
                            <span class="text-muted">{{ $site['total_stages'] - $site['completed_stages'] - $site['in_progress_stages'] }} pending</span>
                        </td>
                        <td>
                            @if($site['overdue_stages'] > 0)
                                <span class="badge bg-danger">{{ $site['overdue_stages'] }} overdue</span>
                                <div class="text-danger small mt-1">+{{ $site['total_delay_days'] }} days</div>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if($site['status'] === 'completed')
                                <x-status-badge status="completed" />
                            @elseif($site['status'] === 'delayed')
                                <x-status-badge status="delayed" />
                            @else
                                <x-status-badge status="on-track" />
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('sites.show', $site['site_id']) }}" class="btn btn-sm btn-light border" onclick="event.stopPropagation();">
                                <i class="bi bi-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <tr class="collapse" id="site-{{ $site['site_id'] }}">
                        <td colspan="7" class="p-0">
                            <div class="p-3" style="background: var(--od-bg-subtle);">
                                <h6 class="fw-semibold mb-3">Stage Details</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm table-borderless mb-0">
                                        <thead>
                                            <tr>
                                                <th>Stage</th>
                                                <th>Status</th>
                                                <th>Progress</th>
                                                <th>Planned Duration</th>
                                                <th>Started</th>
                                                <th>Planned End</th>
                                                <th>Actual End</th>
                                                <th class="text-end">Delay</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($site['stages'] as $stage)
                                                <tr class="{{ $stage['is_overdue'] ? 'table-danger' : '' }}">
                                                    <td class="fw-medium">{{ $stage['label'] }}</td>
                                                    <td><x-status-badge :status="$stage['status']" /></td>
                                                    <td class="tabular-nums">{{ $stage['progress'] }}%</td>
                                                    <td class="text-muted">{{ $stage['planned_duration_days'] ? $stage['planned_duration_days'].' days' : '—' }}</td>
                                                    <td class="text-nowrap">{{ $stage['started_at'] ?? '—' }}</td>
                                                    <td class="text-nowrap">{{ $stage['planned_end_date'] ?? '—' }}</td>
                                                    <td class="text-nowrap">{{ $stage['completed_at'] ?? '—' }}</td>
                                                    <td class="text-end">
                                                        @if($stage['is_overdue'])
                                                            <span class="badge bg-danger">+{{ $stage['delay_days'] }} days</span>
                                                            @if($stage['delay_reason'])
                                                                <div class="small text-muted mt-1">{{ \Illuminate\Support\Str::limit($stage['delay_reason'], 60) }}</div>
                                                            @endif
                                                        @elseif($stage['delay_acknowledged_at'])
                                                            <span class="badge bg-warning text-dark">Acknowledged</span>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-empty-state icon="bi-bar-chart" title="No sites found" description="No sites match the current filters." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>
@endsection
