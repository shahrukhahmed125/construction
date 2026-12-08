{{-- Shared media preview lightbox. Triggers use [data-media-preview] with data-media-* attributes. --}}
<div class="modal fade" id="mediaPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content shadow">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold fs-6 mb-0" data-preview-title>Media Preview</h5>
                    <div class="text-muted small" data-preview-subtitle></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="rounded-3 bg-dark d-flex align-items-center justify-content-center text-white-50 p-3 mb-3" style="min-height: 260px; overflow: hidden;" data-preview-stage>
                    <div class="text-center p-4">
                        <i class="bi bi-image display-4 mb-2" data-preview-icon></i>
                        <div class="small text-white" data-preview-filename></div>
                        <div class="text-white-50 small mt-1">Stored securely as Base64 payload</div>
                    </div>
                </div>
                <dl class="row small mb-0 gy-1">
                    <dt class="col-sm-3 text-muted">Linked Log</dt>
                    <dd class="col-sm-9 mb-0" data-preview-log></dd>
                    <dt class="col-sm-3 text-muted">Uploaded By</dt>
                    <dd class="col-sm-9 mb-0" data-preview-meta></dd>
                </dl>
            </div>
            <div class="modal-footer border-top py-2">
                <a href="#" class="btn btn-sm btn-primary d-none" data-preview-download download>
                    <i class="bi bi-download"></i> Download
                </a>
            </div>
        </div>
    </div>
</div>
