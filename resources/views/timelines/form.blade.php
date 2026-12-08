@extends('layouts.app')

@section('title', $phase ? 'Edit Phase Timeline' : 'New Phase Timeline')

@section('content')
@php
    $isEdit = $phase !== null;
    $formAction = $isEdit ? route('timelines.update', $phase['id']) : route('timelines.store');
    $breadcrumbs = [['label' => 'Phase Timelines', 'url' => route('timelines.index')]];
    if ($isEdit) {
        $breadcrumbs[] = ['label' => $phase['phase_name'], 'url' => route('timelines.index')];
        $breadcrumbs[] = ['label' => 'Edit'];
    } else {
        $breadcrumbs[] = ['label' => 'New Phase Timeline'];
    }
@endphp

<x-page-header
    pretitle="Planning & Workflow"
    :title="$isEdit ? 'Edit ' . $phase['phase_name'] : 'New Phase Timeline'"
    :subtitle="$isEdit ? 'Update the approved baseline and actual/forecast execution dates.' : 'Define an approved schedule baseline, then track actuals and forecast variance.'"
    :breadcrumbs="$breadcrumbs"
/>

<form action="{{ $formAction }}" method="post" data-loading-form>
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif
    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-card title="Phase Details" class="mb-3">
                <div class="od-form-section">
                    <h3>Phase &amp; Site</h3>
                    <span class="text-muted small">Required fields marked *</span>
                </div>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="phase_site" class="form-label required">Construction Site</label>
                        <select id="phase_site" name="site_id" class="form-select" required>
                            <option value="">Select site...</option>
                            @foreach($sites as $site)
                                <option value="{{ $site['id'] }}" @selected((string) old('site_id', $phase?->site_id) === (string) $site['id'])>
                                    {{ $site['code'] }} — {{ $site['name'] }} ({{ $site['project_name'] }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="phase_name" class="form-label required">Phase Name</label>
                        <input id="phase_name" type="text" name="phase_name" class="form-control" maxlength="190"
                               placeholder="e.g., Superstructure Frame (Floors 1–5)"
                               value="{{ old('phase_name', $phase?->phase_name) }}" required>
                    </div>
                </div>
            </x-card>

            <x-card title="Schedule Dates" class="mb-3">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="phase_a_start" class="form-label">Approved Start Date</label>
                        <input id="phase_a_start" type="date" name="approved_start_date" class="form-control"
                               value="{{ old('approved_start_date', $phase?->getRawOriginal('approved_start_date')) }}">
                        <div class="form-text">Leave blank until the baseline is agreed — the row still tracks actuals.</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="phase_a_end" class="form-label">Approved End Date</label>
                        <input id="phase_a_end" type="date" name="approved_end_date" class="form-control"
                               value="{{ old('approved_end_date', $phase?->getRawOriginal('approved_end_date')) }}">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="phase_actual_start" class="form-label">Actual Start Date</label>
                        <input id="phase_actual_start" type="date" name="actual_start_date" class="form-control"
                               value="{{ old('actual_start_date', $phase?->getRawOriginal('actual_start_date')) }}">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="phase_actual_end" class="form-label">Actual End Date</label>
                        <input id="phase_actual_end" type="date" name="actual_end_date" class="form-control"
                               value="{{ old('actual_end_date', $phase?->getRawOriginal('actual_end_date')) }}">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="phase_forecast" class="form-label">Forecast End Date</label>
                        <input id="phase_forecast" type="date" name="forecast_end_date" class="form-control"
                               value="{{ old('forecast_end_date', $phase?->getRawOriginal('forecast_end_date')) }}">
                        <div class="form-text">Used for variance when the phase is not yet complete.</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="phase_progress" class="form-label required">Progress (%)</label>
                        <input id="phase_progress" type="number" name="progress" class="form-control tabular-nums" min="0" max="100"
                               value="{{ old('progress', $phase?->progress ?? 0) }}" required>
                    </div>
                </div>
            </x-card>

            <x-card title="Variance Notes">
                <label for="phase_reason" class="form-label">Variance Reason</label>
                <textarea id="phase_reason" name="variance_reason" class="form-control" rows="3" maxlength="2000"
                          placeholder="e.g., Awaiting revised steel rates, crane maintenance window...">{{ old('variance_reason', $phase?->variance_reason) }}</textarea>
            </x-card>
        </div>

        <div class="col-12 col-lg-4">
            <x-card title="Submission">
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary" data-loading-text="Saving...">
                        <i class="bi bi-check2-circle"></i> {{ $isEdit ? 'Update Phase' : 'Create Phase' }}
                    </button>
                    <a href="{{ route('timelines.index') }}" class="btn btn-light border">Cancel</a>
                </div>
                <hr>
                <p class="small text-muted mb-0">
                    Status is derived automatically: <strong>Completed</strong> at 100% or when an actual end date is set,
                    <strong>Delayed</strong> when the effective end passes the approved end, otherwise <strong>On Track</strong>.
                </p>
            </x-card>
        </div>
    </div>
</form>
@endsection
