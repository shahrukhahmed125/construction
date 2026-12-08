@extends('layouts.app')

@section('title', 'Operational Reports')

@section('content')
<x-page-header
    pretitle="Analytics & Access"
    title="Operational Reports & Analytics"
    subtitle="Site-wise progress, stage distribution, delayed phase variance, demand, and utilization reporting for HODs."
    :breadcrumbs="[['label' => 'Operational Reports']]"
>
    <x-slot:actions>
        <button type="button" class="btn btn-light border" onclick="window.print()">
            <i class="bi bi-printer"></i> Print Report
        </button>
    </x-slot:actions>
</x-page-header>

{{-- Filter Bar --}}
<x-card class="mb-4">
    <form class="row g-3 align-items-end" method="get" action="{{ route('reports.index') }}">
        <div class="col-12 col-md-4">
            <label class="form-label">Construction Site</label>
            <select name="site_id" class="form-select">
                <option value="">All Sites</option>
                @foreach($sites as $site)
                    <option value="{{ $site['id'] }}" @selected((string) request('site_id') === (string) $site['id'])>{{ $site['code'] }} — {{ $site['name'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">From Date</label>
            <input type="date" name="from" class="form-control" value="{{ request('from', date('Y-m-01')) }}">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">To Date</label>
            <input type="date" name="to" class="form-control" value="{{ request('to', date('Y-m-d')) }}">
        </div>
        <div class="col-12 col-md-2 d-grid">
            <button type="submit" class="btn btn-primary">Apply Filters</button>
        </div>
    </form>
</x-card>

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-7">
        <x-card title="Site-Wise Progress Comparison (%)" subtitle="Planned vs. actual completion percentage">
            <div class="od-chart-box">
                <canvas data-chart-type="bar-line" data-chart-payload='@json($charts["site_comparison"] ?? [])'></canvas>
            </div>
        </x-card>
    </div>
    <div class="col-12 col-lg-5">
        <x-card title="Utilization by Demand Head" subtitle="Material & labor category breakdown">
            <div class="od-chart-box">
                <canvas data-chart-type="doughnut" data-chart-payload='@json($charts["head_breakdown"] ?? [])'></canvas>
            </div>
        </x-card>
    </div>
</div>

<x-card title="Delayed Phase & Variance Report" :noPadding="true">
    <div class="od-table-wrap">
        <table class="table od-table">
            <thead>
                <tr>
                    <th>Site</th>
                    <th>Phase</th>
                    <th>Approved Completion</th>
                    <th>Forecast / Actual</th>
                    <th class="text-end">Delay (Days)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($delayedPhases as $phase)
                    <tr>
                        <td class="fw-medium">{{ $phase['site_name'] }}</td>
                        <td>{{ $phase['phase_name'] }}</td>
                        <td class="text-nowrap">{{ $phase['approved_end_date'] }}</td>
                        <td class="text-nowrap">{{ $phase['forecast_end_date'] }}</td>
                        <td class="text-end tabular-nums text-danger fw-bold">+{{ $phase['delay_days'] }}</td>
                        <td><x-status-badge :status="$phase['status']" /></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty-state icon="bi-check-circle" title="No delayed phases" description="All construction phases are currently within approved schedule baselines." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>
@endsection
