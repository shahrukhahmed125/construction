@extends('layouts.app')

@section('title', 'Submit Daily Progress Log')

@section('content')
<x-page-header
    pretitle="Site Operations"
    title="Submit Daily Progress Log"
    subtitle="Mobile-ready field report for daily site work summary, workforce count, and base64 photo/video evidence."
    :breadcrumbs="[
        ['label' => 'Daily Progress Logs', 'url' => route('daily-logs.index')],
        ['label' => 'New Report']
    ]"
/>

<form action="{{ route('daily-logs.store') }}" method="post" data-loading-form>
    @csrf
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
                            $selSiteId = old('site_id', request('site_id'));
                            $selSite = $selSiteId ? collect($sites)->firstWhere('id', (int) $selSiteId) : null;
                        @endphp
                        <select id="site_id" name="site_id" class="form-select" data-remote="sites" required>
                            <option value="">Select assigned site...</option>
                            @if($selSite)
                                <option value="{{ $selSite['id'] }}" selected>{{ $selSite['code'] }} — {{ $selSite['name'] }}</option>
                            @endif
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="report_date" class="form-label required">Report Date</label>
                        <input id="report_date" type="date" name="report_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>

                    <div class="col-12">
                        <label for="title" class="form-label required">Report Title</label>
                        <input id="title" type="text" name="title" class="form-control" placeholder="e.g., Foundation Pouring — Sector B & Column Rebar" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="supervisor_name" class="form-label required">Site Supervisor Name</label>
                        <input id="supervisor_name" type="text" name="supervisor_name" class="form-control" placeholder="Full name of supervising engineer/foreman" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="worker_count" class="form-label required">Worker Count</label>
                        <input id="worker_count" type="number" name="worker_count" class="form-control" min="0" max="100000" placeholder="e.g., 38" required>
                        <div class="form-text">Total on-site labor &amp; skilled trade headcount for this shift.</div>
                    </div>

                    <div class="col-12">
                        <label for="work_summary" class="form-label required">Work Summary</label>
                        <textarea id="work_summary" name="work_summary" rows="5" class="form-control" placeholder="Describe completed activities, structural progress, material usage, weather/site blockers..." required></textarea>
                    </div>
                </div>
            </x-card>

            {{-- Base64 Media Uploader --}}
            <x-card title="Photos & Videos (Base64 Capture)" subtitle="Supports JPG, PNG, WEBP (max 5 MB) and MP4, WEBM, MOV (max 25 MB).">
                <div data-media-uploader @foreach(\App\Support\UploadPolicy::dataAttributes() as $attr => $val) {{ $attr }}="{{ $val }}" @endforeach>
                    <div class="alert alert-danger py-2 small d-none" data-upload-error></div>

                    <div class="od-dropzone mb-3" data-dropzone>
                        <i class="bi bi-cloud-arrow-up fs-2 text-primary d-block mb-1"></i>
                        <div class="fw-semibold">Tap to select photos/videos or drag &amp; drop</div>
                        <div class="text-muted small">Converted client-side to validated base64 attachments with live previews</div>
                        <input type="file" class="d-none" data-file-input multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime" capture="environment">
                    </div>

                    <div class="row g-2" data-preview-grid></div>
                    <div data-payload-inputs></div>
                </div>
            </x-card>
        </div>

        <div class="col-12 col-lg-4">
            <x-card title="Submission Metadata">
                <dl class="row small gy-2 mb-3">
                    <dt class="col-5 text-muted">Reporting User</dt>
                    <dd class="col-7 fw-semibold mb-0">Operations Lead</dd>

                    <dt class="col-5 text-muted">Submission Time</dt>
                    <dd class="col-7 font-mono-code mb-0">Auto-stamped</dd>

                    <dt class="col-5 text-muted">Storage Strategy</dt>
                    <dd class="col-7 mb-0">Compressed Base64 Storage</dd>
                </dl>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary" data-loading-text="Submitting Log...">
                        <i class="bi bi-check2-circle"></i> Submit Daily Report
                    </button>
                    <button type="submit" name="submit_mode" value="draft" class="btn btn-light border" data-loading-text="Saving Draft...">
                        <i class="bi bi-save"></i> Save as Draft
                    </button>
                    <a href="{{ route('daily-logs.index') }}" class="btn btn-light border">Cancel</a>
                </div>
            </x-card>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script type="module" src="{{ asset('assets/js/media-uploader.js') }}"></script>
@endpush
