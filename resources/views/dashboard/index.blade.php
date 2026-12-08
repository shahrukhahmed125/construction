@extends('layouts.app')

@section('title', 'Executive Dashboard')

@section('content')
<x-page-header
    pretitle="Construction Operations"
    title="Executive Operations Dashboard"
    subtitle="Real-time site progress, construction stages, schedule variances, and ERP-linked expenditure summaries."
    :breadcrumbs="[['label' => 'Dashboard']]"
>
    <x-slot:actions>
        <a href="{{ route('reports.index') }}" class="btn btn-light border">
            <i class="bi bi-file-earmark-bar-graph"></i> Operational Reports
        </a>
        <a href="{{ route('daily-logs.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Submit Daily Log
        </a>
    </x-slot:actions>
</x-page-header>

{{-- Needs Attention strip — decision-first actionable items --}}
@php
    $attentionItems = collect([
        ['count' => $stats['pending_requests'] ?? 0, 'label' => 'Pending HOD approvals', 'hint' => 'Site requests awaiting review', 'url' => route('requests.index'), 'icon' => 'bi-inbox', 'tone' => 'warning'],
        ['count' => $stats['delayed_phases'] ?? 0, 'label' => 'Delayed phases', 'hint' => 'Schedule variance requires attention', 'url' => route('timelines.index'), 'icon' => 'bi-exclamation-triangle', 'tone' => 'danger'],
        ['count' => $stats['pending_demands'] ?? 0, 'label' => 'Demands awaiting approval', 'hint' => 'Fund requests pending decision', 'url' => route('demands.index'), 'icon' => 'bi-receipt', 'tone' => 'info'],
    ])->filter(fn (array $item): bool => $item['count'] > 0)->values();
@endphp

@if($attentionItems->isNotEmpty())
    <div class="row g-3 mb-4">
        @foreach($attentionItems as $item)
            <div class="col-12 col-md-4">
                <a href="{{ $item['url'] }}" class="od-attention-card tone-{{ $item['tone'] }} d-flex align-items-center gap-3 text-decoration-none">
                    <span class="od-attention-icon"><i class="bi {{ $item['icon'] }}"></i></span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="od-attention-count tabular-nums">{{ $item['count'] }}</div>
                        <div class="fw-semibold small">{{ $item['label'] }}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">{{ $item['hint'] }} &rarr;</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endif

{{-- Operations Overview Banner (Madni + Printing_Software Pattern) --}}
<div class="od-overview-banner d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
    <div class="d-flex align-items-center gap-3">
        <span class="od-stat-icon tone-primary">
            <i class="bi bi-building-gear"></i>
        </span>
        <div>
            <div class="fw-bold">Portfolio Operations Overview</div>
            <div class="text-muted small">
                Monitoring <strong>{{ $stats['active_sites'] ?? 0 }} active sites</strong> across
                <strong>{{ $stats['total_projects'] ?? 0 }} projects</strong>
                @if(($stats['delayed_phases'] ?? 0) > 0)
                    &middot; <span class="text-danger fw-semibold">{{ $stats['delayed_phases'] }} delayed phases require review</span>
                @endif
            </div>
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('projects.index') }}" class="btn btn-sm btn-light border">
            <i class="bi bi-folder2-open"></i> All Projects
        </a>
        <a href="{{ route('sites.index') }}" class="btn btn-sm btn-light border">
            <i class="bi bi-buildings"></i> All Sites
        </a>
        <a href="{{ route('stages.index') }}" class="btn btn-sm btn-light border">
            <i class="bi bi-diagram-3"></i> Stage Matrix
        </a>
        <a href="{{ route('requests.create') }}" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-inbox"></i> New Request
        </a>
    </div>
</div>

{{-- Primary KPI Row — actionable metrics first --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <x-stat-card
            label="Pending Site Requests"
            :value="$stats['pending_requests'] ?? 0"
            icon="bi-inbox"
            tone="amber"
        >
            <x-slot:meta>
                <a href="{{ route('requests.index') }}" class="text-decoration-none text-primary fw-semibold">Open HOD approval queue &rarr;</a>
            </x-slot:meta>
        </x-stat-card>
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card
            label="Delayed Phases"
            :value="$stats['delayed_phases'] ?? 0"
            icon="bi-exclamation-triangle"
            tone="coral"
        >
            <x-slot:meta>
                <a href="{{ route('timelines.index') }}" class="text-decoration-none text-danger fw-semibold">Review variance schedule &rarr;</a>
            </x-slot:meta>
        </x-stat-card>
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card
            label="Projects / Sites"
            :value="($stats['total_projects'] ?? 0) . ' / ' . ($stats['total_sites'] ?? 0)"
            icon="bi-buildings"
            tone="primary"
        >
            <x-slot:meta>
                <span class="text-success fw-semibold">{{ $stats['active_sites'] ?? 0 }} active</span> operational sites
            </x-slot:meta>
        </x-stat-card>
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card
            label="Avg. Site Completion"
            :value="($stats['avg_completion'] ?? 0) . '%'"
            icon="bi-speedometer2"
            tone="success"
        >
            <x-slot:meta>
                Across active construction phases
            </x-slot:meta>
        </x-stat-card>
    </div>
</div>

{{-- Secondary ERP Financial & Resource Summaries --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <x-stat-card
            label="Approved Portfolio Budget"
            :value="$stats['budget_formatted'] ?? 'PKR 0'"
            icon="bi-wallet2"
            tone="cyan"
        >
            <x-slot:meta>
                Spent: <span class="fw-semibold">{{ $stats['expense_formatted'] ?? 'PKR 0' }}</span>
            </x-slot:meta>
        </x-stat-card>
    </div>
    <div class="col-12 col-md-4">
        <x-stat-card
            label="Active Demands"
            :value="$stats['demands_total_formatted'] ?? 'PKR 0'"
            icon="bi-receipt-cutoff"
            tone="purple"
        >
            <x-slot:meta>
                {{ $stats['demands_count'] ?? 0 }} demands · <span class="fw-semibold text-warning">{{ $stats['pending_demands'] ?? 0 }} pending</span>
            </x-slot:meta>
        </x-stat-card>
    </div>
    <div class="col-12 col-md-4">
        <x-stat-card
            label="Verified Utilizations"
            :value="$stats['utilizations_total_formatted'] ?? 'PKR 0'"
            icon="bi-clipboard2-check"
            tone="green"
        >
            <x-slot:meta>
                <span class="fw-semibold text-success">{{ $stats['utilization_rate'] ?? 0 }}%</span> of approved demand funds
            </x-slot:meta>
        </x-stat-card>
    </div>
</div>

{{-- Charts Row --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <x-card title="Monthly Demand vs. Utilization Trend" subtitle="Operational fund drawdown across active sites">
            <x-slot:actions>
                <a href="{{ route('reports.index') }}" class="btn btn-sm btn-light border">Detailed Report</a>
            </x-slot:actions>
            <div class="od-chart-box">
                <canvas data-chart-type="bar-line" data-chart-payload='@json($charts["monthly_trend"] ?? [])'></canvas>
            </div>
        </x-card>
    </div>
    <div class="col-12 col-lg-4">
        <x-card title="Sites by Construction Stage" subtitle="2D Design, 3D Design, BOQ, Construction">
            <div class="od-chart-box">
                <canvas data-chart-type="doughnut" data-chart-payload='@json($charts["stage_distribution"] ?? [])'></canvas>
            </div>
        </x-card>
    </div>
</div>

{{-- Site Progress Summaries & Delayed Phases / Upcoming Milestones --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-xl-7">
        <x-card title="Active Site Progress & Current Stage" :noPadding="true">
            <x-slot:actions>
                <a href="{{ route('sites.index') }}" class="btn btn-sm btn-light border">All Sites</a>
            </x-slot:actions>
            <div class="od-table-wrap">
                <table class="table od-table">
                    <thead>
                        <tr>
                            <th>Site</th>
                            <th>Current Stage</th>
                            <th>Progress</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($siteSummaries as $site)
                            @php
                                $siteInitials = collect(explode(' ', trim($site['name'])))
                                    ->filter()
                                    ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->take(2)
                                    ->implode('');
                                $siteTones = ['primary', 'indigo', 'purple', 'teal', 'cyan', 'green'];
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="od-stat-icon od-feed-icon od-site-avatar tone-{{ $siteTones[$loop->index % count($siteTones)] }} flex-shrink-0">{{ $siteInitials }}</span>
                                        <div class="min-w-0">
                                            <div class="fw-semibold">{{ $site['name'] }}</div>
                                            <div class="text-muted small font-mono-code">{{ $site['code'] }} &middot; {{ $site['project_name'] }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="od-badge od-badge-neutral">{{ $site['current_stage_label'] }}</span></td>
                                <td style="min-width: 130px;">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 6px;">
                                            <div class="progress-bar bg-primary" style="width: {{ $site['progress'] }}%"></div>
                                        </div>
                                        <span class="small fw-semibold tabular-nums">{{ $site['progress'] }}%</span>
                                    </div>
                                </td>
                                <td><x-status-badge :status="$site['status']" /></td>
                                <td class="text-end od-actions-cell">
                                    <a href="{{ route('sites.show', $site['id']) }}" class="btn btn-sm btn-light border">Monitor</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-empty-state icon="bi-buildings" title="No sites available" description="Sites linked to your ERP projects will appear here." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>

    <div class="col-12 col-xl-5">
        <x-card title="Delayed Phases & Upcoming Milestones" :noPadding="true">
            <x-slot:actions>
                <a href="{{ route('timelines.index') }}" class="btn btn-sm btn-light border">Full Timeline</a>
            </x-slot:actions>
            <div class="list-group list-group-flush">
                @forelse($milestones as $milestone)
                    <div class="list-group-item px-3 py-3">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div>
                                <div class="fw-semibold">{{ $milestone['phase_name'] }}</div>
                                <div class="text-muted small">{{ $milestone['site_name'] }} &middot; Target: {{ $milestone['approved_end_date'] }}</div>
                            </div>
                            <x-status-badge :status="$milestone['status']" />
                        </div>
                        <div class="mt-2">
                            <x-timeline-bar
                                :approvedLeft="$milestone['approved_left']"
                                :approvedWidth="$milestone['approved_width']"
                                :actualLeft="$milestone['actual_left']"
                                :actualWidth="$milestone['actual_width']"
                                :delayed="$milestone['delay_days'] > 0"
                                :completed="$milestone['status'] === 'completed'"
                            />
                            <div class="d-flex justify-content-between small text-muted mt-1">
                                <span>Progress: <strong class="tabular-nums">{{ $milestone['progress'] }}%</strong></span>
                                @if($milestone['delay_days'] > 0)
                                    <span class="text-danger fw-semibold">+{{ $milestone['delay_days'] }} days variance</span>
                                @else
                                    <span class="text-success fw-semibold">On schedule</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="bi-calendar-check" title="No upcoming milestones" description="Phase timelines will show schedule comparisons here." />
                @endforelse
            </div>
        </x-card>
    </div>
</div>

{{-- Recent Daily Progress Reports & Pending Site Requests --}}
<div class="row g-3">
    <div class="col-12 col-lg-6">
        <x-card title="Recent Daily Progress Logs" :noPadding="true">
            <x-slot:actions>
                <a href="{{ route('daily-logs.index') }}" class="btn btn-sm btn-light border">View All</a>
            </x-slot:actions>
            <div class="list-group list-group-flush">
                @forelse($recentLogs as $log)
                    <a href="{{ route('daily-logs.show', $log['id']) }}" class="list-group-item list-group-item-action px-3 py-3 d-flex align-items-start gap-3">
                        <span class="od-stat-icon od-feed-icon tone-teal flex-shrink-0">
                            <i class="bi bi-journal-check"></i>
                        </span>
                        <span class="min-w-0 flex-grow-1">
                            <span class="d-flex justify-content-between align-items-start gap-2">
                                <span class="fw-semibold">{{ $log['title'] }}</span>
                                <span class="od-badge od-badge-neutral tabular-nums flex-shrink-0">{{ $log['worker_count'] }} workers</span>
                            </span>
                            <span class="text-muted small d-block">{{ $log['site_name'] }} &middot; Supervisor: {{ $log['supervisor_name'] }}</span>
                            <span class="text-secondary small mt-1 d-block text-truncate">{{ $log['work_summary'] }}</span>
                            <span class="text-muted mt-1 d-block" style="font-size: 0.72rem;">
                                <i class="bi bi-calendar3 me-1"></i>{{ $log['report_date'] }} &middot; Reported by {{ $log['reported_by'] }}
                            </span>
                        </span>
                    </a>
                @empty
                    <x-empty-state icon="bi-journal-text" title="No daily logs yet" description="Field supervisors can submit daily progress logs with media." />
                @endforelse
            </div>
        </x-card>
    </div>

    <div class="col-12 col-lg-6">
        <x-card title="Pending Site Requests (HOD Queue)" :noPadding="true">
            <x-slot:actions>
                <a href="{{ route('requests.index') }}" class="btn btn-sm btn-light border">Manage Queue</a>
            </x-slot:actions>
            <div class="list-group list-group-flush">
                @forelse($pendingRequests as $req)
                    <a href="{{ route('requests.show', $req['id']) }}" class="list-group-item list-group-item-action px-3 py-3 d-flex align-items-start gap-3">
                        <span class="od-stat-icon od-feed-icon tone-indigo flex-shrink-0">
                            <i class="bi bi-inbox"></i>
                        </span>
                        <span class="min-w-0 flex-grow-1">
                            <span class="d-flex justify-content-between align-items-start gap-2">
                                <span class="min-w-0">
                                    <span class="font-mono-code text-primary small">{{ $req['code'] }}</span>
                                    <span class="fw-semibold ms-1">{{ $req['title'] }}</span>
                                </span>
                                <x-status-badge :status="$req['status']" />
                            </span>
                            <span class="text-muted small d-block">{{ $req['site_name'] }} &middot; {{ $req['category'] }}</span>
                            <span class="text-muted mt-1 d-block" style="font-size: 0.72rem;">
                                Submitted {{ $req['submitted_at'] }} by {{ $req['requested_by'] }}
                            </span>
                        </span>
                    </a>
                @empty
                    <x-empty-state icon="bi-check2-circle" title="All caught up" description="There are no pending site requests awaiting HOD approval." />
                @endforelse
            </div>
        </x-card>
    </div>
</div>
@endsection
