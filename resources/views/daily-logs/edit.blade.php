@extends('layouts.app')

@section('title', 'Edit Daily Progress Log')

@section('content')
<x-page-header
    pretitle="Site Operations"
    title="Edit Daily Progress Log"
    subtitle="Update the report details for {{ $log['site_code'] }} — {{ $log['site_name'] }}."
    :breadcrumbs="[
        ['label' => 'Daily Progress Logs', 'url' => route('daily-logs.index')],
        ['label' => $log['title'], 'url' => route('daily-logs.show', $log['id'])],
        ['label' => 'Edit']
    ]"
/>

<form action="{{ route('daily-logs.update', $log['id']) }}" method="post" data-loading-form>
    @csrf
    @method('PUT')
    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-card title="Report Details" class="mb-3">
                <div class="od-form-section">
                    <h3>Site &amp; Shift Identification</h3>
                    <span class="text-muted small">Required fields marked *</span>
                </div>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="site_id" class="form-label required">Construction Site</label>
                        @php
                            $selSiteId = old('site_id', $log->site_id);
                            $selSite = $selSiteId ? collect($sites)->firstWhere('id', (int) $selSiteId) : null;
                        @endphp
                        <select id="site_id" name="site_id" class="form-select" data-remote="sites" required>
                            <option value="">Select site...</option>
                            @if($selSite)
                                <option value="{{ $selSite['id'] }}" selected>{{ $selSite['code'] }} — {{ $selSite['name'] }}</option>
                            @endif
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="report_date" class="form-label required">Report Date</label>
                        <input id="report_date" type="date" name="report_date" class="form-control" value="{{ old('report_date', $log->getRawOriginal('report_date')) }}" required>
                    </div>

                    <div class="col-12">
                        <label for="title" class="form-label required">Report Title</label>
                        <input id="title" type="text" name="title" class="form-control" value="{{ old('title', $log->getRawOriginal('title')) }}" maxlength="190" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="supervisor_name" class="form-label required">Site Supervisor Name</label>
                        <input id="supervisor_name" type="text" name="supervisor_name" class="form-control" value="{{ old('supervisor_name', $log->getRawOriginal('supervisor_name')) }}" maxlength="190" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="worker_count" class="form-label required">Worker Count</label>
                        <input id="worker_count" type="number" name="worker_count" class="form-control" min="0" max="100000" value="{{ old('worker_count', $log->getRawOriginal('worker_count')) }}" required>
                    </div>

                    <div class="col-12">
                        <label for="work_summary" class="form-label required">Work Summary</label>
                        <textarea id="work_summary" name="work_summary" rows="5" class="form-control" maxlength="10000" required>{{ old('work_summary', $log->getRawOriginal('work_summary')) }}</textarea>
                    </div>
                </div>
            </x-card>

            <x-card title="Attached Media" subtitle="Existing attachments ({{ $log->attachments->count() }}) are managed from the media gallery.">
                <a href="{{ route('media.index') }}" class="btn btn-sm btn-light border">
                    <i class="bi bi-images"></i> Open Media Gallery
                </a>
            </x-card>
        </div>

        <div class="col-12 col-lg-4">
            <x-card title="Submission">
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary" data-loading-text="Saving Changes...">
                        <i class="bi bi-check-lg"></i> Save Changes
                    </button>
                    @if(in_array($log['status'], ['draft', 'returned'], true))
                        <button type="submit" name="submit_mode" value="draft" class="btn btn-light border" data-loading-text="Saving Draft...">
                            <i class="bi bi-save"></i> Save as Draft
                        </button>
                    @endif
                    <a href="{{ route('daily-logs.show', $log['id']) }}" class="btn btn-light border">Cancel</a>
                </div>
            </x-card>
        </div>
    </div>
</form>
@endsection
