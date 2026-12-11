@extends('layouts.app')

@section('title', 'Media Gallery')

@section('content')
<x-page-header
    pretitle="Site Operations"
    title="Site Media Gallery"
    subtitle="Securely stored photos and videos linked to construction sites and daily progress logs."
    :count="count($mediaItems)"
    :breadcrumbs="[['label' => 'Media Gallery']]"
>
    <x-slot:actions>
        @if(auth()->user()->canSubmitOperational())
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadMediaModal">
                <i class="bi bi-cloud-upload"></i> Upload Media
            </button>
        @endif
    </x-slot:actions>
</x-page-header>

<x-card :noPadding="true" class="mb-4">
    <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="background-color: var(--od-bg-subtle);">
        <div class="btn-group btn-group-sm" role="group" aria-label="Media type filter">
            <button type="button" class="btn btn-primary" data-media-filter="all">All Media</button>
            <button type="button" class="btn btn-light border" data-media-filter="photo">Photos</button>
            <button type="button" class="btn btn-light border" data-media-filter="video">Videos</button>
        </div>
        <span class="text-muted small">{{ count($mediaItems) }} files indexed (thumbnails served on listing)</span>
    </div>

    <div class="p-3">
        @if(count($mediaItems) > 0)
            <div class="row g-3">
                @foreach($mediaItems as $item)
                    <div class="col-6 col-md-4 col-xl-3" data-media-card data-media-type="{{ $item['media_type'] }}">
                        <div class="od-media-card border rounded-3 p-2 h-100 d-flex flex-column shadow-sm" style="background-color: var(--od-bg-surface);">
                            <button type="button"
                                    class="od-media-thumb mb-2 d-flex align-items-center justify-content-center text-white-50 border-0 p-0 w-100"
                                    data-media-preview
                                    data-media-filename="{{ $item['filename'] }}"
                                    data-media-type="{{ $item['media_type'] }}"
                                    data-media-site="{{ $item['site_name'] }}"
                                    data-media-log="{{ $item['log_title'] }}"
                                    data-media-uploader="{{ $item['uploaded_by'] }}"
                                    data-media-date="{{ $item['uploaded_at'] }}"
                                    data-media-size="{{ $item['size'] }}"
                                    data-media-download="{{ route('media.download', $item['id']) }}"
                                    @if($item['media_type'] === 'video')
                                        data-media-src="{{ route('media.file', $item['id']) }}"
                                    @elseif(!empty($item['thumb']))
                                        data-media-src="{{ $item['thumb'] }}"
                                    @endif>
                                @if($item['media_type'] === 'video')
                                    <video src="{{ route('media.file', $item['id']) }}" muted playsinline preload="metadata"></video>
                                    <i class="bi bi-camera-video position-absolute" style="top:50%;left:50%;transform:translate(-50%,-50%);font-size:1.5rem;color:#fff;text-shadow:0 1px 4px rgba(0,0,0,.6);"></i>
                                @elseif(!empty($item['thumb']))
                                    <img src="{{ $item['thumb'] }}" alt="{{ $item['filename'] }}">
                                @elseif($item['media_type'] === 'pdf' && \App\Models\Setting::get('general.placeholder_path'))
                                    <img src="{{ route('settings.asset', 'placeholder') }}" alt="{{ $item['filename'] }}" style="object-fit: cover;">
                                @else
                                    <i class="bi bi-{{ $item['media_type'] === 'pdf' ? 'file-earmark-pdf' : 'image' }} fs-1"></i>
                                @endif
                                <span class="badge bg-dark bg-opacity-75 position-absolute top-0 start-0 m-2 text-uppercase">{{ $item['media_type'] }}</span>
                                <span class="badge bg-primary position-absolute bottom-0 end-0 m-2 font-mono-code">{{ $item['size'] }}</span>
                            </button>
                            <div class="fw-semibold small text-truncate">{{ $item['filename'] }}</div>
                            <div class="text-muted small text-truncate">{{ $item['site_name'] }}</div>
                            <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                Log: {{ $item['log_title'] }}<br>
                                By {{ $item['uploaded_by'] }} &middot; {{ $item['uploaded_at'] }}
                            </div>
                            <div class="d-flex gap-2 mt-2">
                                <a href="{{ route('media.download', $item['id']) }}" class="btn btn-sm btn-light border flex-fill" download>
                                    <i class="bi bi-download"></i> Download
                                </a>
                                @if(auth()->user()->canSubmitOperational())
                                    <form action="{{ route('media.destroy', $item['id']) }}" method="post" class="flex-fill">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger w-100"
                                            data-confirm="Delete media file '{{ $item['filename'] }}'? This cannot be undone."
                                            data-confirm-title="Delete Media" data-confirm-label="Delete" data-confirm-tone="danger">
                                            <i class="bi bi-trash"></i> Delete
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <x-empty-state icon="bi-images" title="No media uploaded" description="Upload site photos and videos from daily logs or here." />
        @endif
    </div>
</x-card>

{{-- Upload Base64 Media Modal --}}
<div class="modal fade" id="uploadMediaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold fs-6">Upload Site Photos &amp; Videos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('media.store') }}" method="post" data-loading-form>
                @csrf
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label required">Construction Site</label>
                            @php $selMediaSiteId = old('site_id'); $selMediaSite = $selMediaSiteId ? collect($sites)->firstWhere('id', (int) $selMediaSiteId) : null; @endphp
                            <select name="site_id" class="form-select" data-remote="sites" required>
                                <option value="">Select site...</option>
                                @if($selMediaSite)
                                    <option value="{{ $selMediaSite['id'] }}" selected>{{ $selMediaSite['code'] }} — {{ $selMediaSite['name'] }}</option>
                                @endif
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Linked Progress Log (Optional)</label>
                            <select name="daily_log_id" class="form-select">
                                <option value="">Site-level gallery</option>
                                @foreach($logs as $log)
                                    <option value="{{ $log['id'] }}">{{ $log['report_date'] }} — {{ $log['title'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div data-media-uploader @foreach(\App\Support\UploadPolicy::dataAttributes() as $attr => $val) {{ $attr }}="{{ $val }}" @endforeach>
                        <div class="alert alert-danger py-2 small d-none" data-upload-error></div>
                        <div class="od-dropzone mb-3" data-dropzone>
                            <i class="bi bi-cloud-arrow-up fs-2 text-primary d-block mb-1"></i>
                            <div class="fw-semibold">Select photos or videos to encode as base64</div>
                            <input type="file" class="d-none" data-file-input multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime">
                        </div>
                        <div class="row g-2" data-preview-grid></div>
                        <div data-payload-inputs></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" data-loading-text="Uploading...">Upload Media</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Media Preview Lightbox Modal --}}
<x-media-preview-modal />
@endsection

@push('scripts')
<script type="module" src="{{ asset('assets/js/media-uploader.js') }}"></script>
@endpush
