@extends('layouts.app')

@section('title', $log['title'])

@section('content')
<x-page-header
    :title="$log['title']"
    :subtitle="$log['site_code'] . ' — ' . $log['site_name'] . ' · Report Date: ' . $log['report_date']"
    :breadcrumbs="[
        ['label' => 'Daily Progress Logs', 'url' => route('daily-logs.index')],
        ['label' => 'Report #' . $log['id']]
    ]"
>
    <x-slot:actions>
        @if($log['status'] !== 'verified' && (auth()->id() === $log['user_id'] || auth()->user()->canVerifyDailyLogs()))
            <a href="{{ route('daily-logs.edit', $log['id']) }}" class="btn btn-light border">
                <i class="bi bi-pencil"></i> Edit
            </a>
        @endif
        @if($log['status'] !== 'verified' && (auth()->id() === $log['user_id'] || auth()->user()->canVerifyDailyLogs()))
            <form action="{{ route('daily-logs.destroy', $log['id']) }}" method="post" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-light border text-danger"
                data-confirm="Delete daily report '{{ $log['title'] }}'? Its attachments will also be removed."
                data-confirm-title="Delete Report" data-confirm-label="Delete" data-confirm-tone="danger">
                <i class="bi bi-trash"></i> Delete
            </button>
            </form>
        @endif
        <a href="{{ route('sites.show', $log['site_id']) }}" class="btn btn-light border">View Site Hub</a>
        <a href="{{ route('daily-logs.index') }}" class="btn btn-light border">Back to Logs</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <x-card title="Work Summary" class="mb-3">
            <p class="mb-0 text-secondary" style="white-space: pre-line;">{{ $log['work_summary'] }}</p>
        </x-card>

        <x-card title="Attached Site Media ({{ count($attachments) }})">
            @if(count($attachments) > 0)
                <div class="row g-3">
                    @foreach($attachments as $media)
                        <div class="col-6 col-md-4">
                            <div class="od-media-card border rounded-3 p-2 h-100" style="background-color: var(--od-bg-surface);">
                                <button type="button"
                                        class="od-media-thumb mb-2 d-flex align-items-center justify-content-center text-white-50 border-0 p-0 w-100"
                                        data-media-preview
                                        data-media-filename="{{ $media->filename }}"
                                        data-media-type="{{ $media->media_type }}"
                                        data-media-site="{{ $media->site_name ?? '' }}"
                                        data-media-log="{{ $log['title'] }}"
                                        data-media-uploader="{{ $media->uploaded_by }}"
                                        data-media-date="{{ $media->uploaded_at }}"
                                        data-media-download="{{ route('media.download', $media->id) }}"
                                        @if($media->media_type === 'video')
                                            data-media-src="{{ route('media.file', $media->id) }}"
                                        @elseif(!empty($media->thumb))
                                            data-media-src="{{ $media->thumb }}"
                                        @endif>
                                    @if($media->media_type === 'video')
                                        <video src="{{ route('media.file', $media->id) }}" muted playsinline preload="metadata"></video>
                                        <i class="bi bi-camera-video position-absolute" style="top:50%;left:50%;transform:translate(-50%,-50%);font-size:1.5rem;color:#fff;text-shadow:0 1px 4px rgba(0,0,0,.6);"></i>
                                    @elseif(!empty($media->thumb))
                                        <img src="{{ $media->thumb }}" alt="{{ $media->filename }}">
                                    @else
                                        <i class="bi bi-image fs-1"></i>
                                    @endif
                                    <span class="badge bg-dark bg-opacity-75 position-absolute top-0 start-0 m-2 text-uppercase">{{ $media['media_type'] }}</span>
                                </button>
                                <div class="fw-semibold small text-truncate">{{ $media['filename'] }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    {{ $media['uploaded_by'] }} &middot; {{ $media['uploaded_at'] }}
                                </div>
                                <a href="{{ route('media.download', $media->id) }}" class="btn btn-sm btn-light border w-100 mt-2" download>
                                    <i class="bi bi-download"></i> Download
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <x-empty-state icon="bi-images" title="No media attached" description="No photos or videos were attached to this daily report." />
            @endif
        </x-card>
    </div>

    <div class="col-12 col-lg-4">
        <x-card title="Report Metadata">
            <dl class="row small gy-2 mb-0">
                <dt class="col-5 text-muted">Site</dt>
                <dd class="col-7 fw-semibold mb-0">{{ $log['site_name'] }}</dd>

                <dt class="col-5 text-muted">Report Date</dt>
                <dd class="col-7 mb-0">{{ $log['report_date'] }}</dd>

                <dt class="col-5 text-muted">Submitted At</dt>
                <dd class="col-7 font-mono-code mb-0">{{ $log['submitted_at'] }}</dd>

                <dt class="col-5 text-muted">Worker Count</dt>
                <dd class="col-7 fw-bold tabular-nums mb-0">{{ $log['worker_count'] }}</dd>

                <dt class="col-5 text-muted">Supervisor</dt>
                <dd class="col-7 mb-0">{{ $log['supervisor_name'] }}</dd>

                <dt class="col-5 text-muted">Reported By</dt>
                <dd class="col-7 mb-0">{{ $log['reported_by'] }}</dd>

                <dt class="col-5 text-muted">Status</dt>
                <dd class="col-7 mb-0"><x-status-badge :status="$log['status']" /></dd>
            </dl>
        </x-card>

        <x-card title="Verification" class="mt-3">
            @if($log['status'] === 'verified')
                <dl class="row small gy-2 mb-0">
                    <dt class="col-5 text-muted">Verified By</dt>
                    <dd class="col-7 mb-0">{{ $log['verified_by_name'] ?? '—' }}</dd>

                    <dt class="col-5 text-muted">Verified At</dt>
                    <dd class="col-7 mb-0">{{ $log['verified_at']?->format('M d, Y H:i') ?? '—' }}</dd>
                </dl>
            @elseif($log['status'] === 'returned')
                <div class="alert alert-warning small mb-0 py-2">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    Returned for correction{{ $log['review_remarks'] ? ': ' . $log['review_remarks'] : '.' }}
                </div>
            @else
                <p class="text-muted small mb-2">Awaiting Site Manager verification.</p>
            @endif

            @if($log['review_remarks'] && $log['status'] !== 'returned')
                <div class="text-muted small mt-2"><strong>Remarks:</strong> {{ $log['review_remarks'] }}</div>
            @endif

            @if($log['status'] === 'submitted' && auth()->user()->canVerifyDailyLogs())
                <div class="d-grid gap-2 mt-3">
                    <form action="{{ route('daily-logs.verify', $log['id']) }}" method="post">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-success w-100">
                            <i class="bi bi-check2-circle"></i> Verify Report
                        </button>
                    </form>
                    <button type="button" class="btn btn-sm btn-outline-warning w-100" data-bs-toggle="collapse" data-bs-target="#returnLogForm">
                        <i class="bi bi-arrow-counterclockwise"></i> Return for Correction
                    </button>
                    <div class="collapse" id="returnLogForm">
                        <form action="{{ route('daily-logs.return', $log['id']) }}" method="post" class="border rounded-3 p-2 mt-1">
                            @csrf
                            <label class="form-label small mb-1">Reason for returning <span class="text-danger">*</span></label>
                            <textarea name="review_remarks" rows="2" class="form-control form-control-sm mb-2" required placeholder="Explain what needs to be corrected..."></textarea>
                            <button type="submit" class="btn btn-sm btn-warning w-100">Return Report</button>
                        </form>
                    </div>
                </div>
            @endif
        </x-card>
    </div>
</div>

<x-media-preview-modal />
@endsection
