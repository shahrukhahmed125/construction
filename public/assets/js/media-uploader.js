/**
 * Construction — Base64 Photo & Video Uploader (Vanilla JS)
 * Validates MIME types & sizes, generates client-side previews, and binds base64 payloads.
 */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-media-uploader]').forEach(setupMediaUploader);
});

function setupMediaUploader(root) {
    const dropzone = root.querySelector('[data-dropzone]');
    const fileInput = root.querySelector('[data-file-input]');
    const previewGrid = root.querySelector('[data-preview-grid]');
    const payloadWrap = root.querySelector('[data-payload-inputs]');
    const errorBox = root.querySelector('[data-upload-error]');

    const maxImageBytes = Number(root.getAttribute('data-max-image-mb') || 5) * 1024 * 1024;
    const maxVideoBytes = Number(root.getAttribute('data-max-video-mb') || 25) * 1024 * 1024;
    const maxDocBytes = Number(root.getAttribute('data-max-doc-mb') || 10) * 1024 * 1024;
    const allowPdf = root.getAttribute('data-allow-pdf') === 'true';
    const allowPhotos = root.getAttribute('data-allow-photos') !== 'false';
    const allowVideos = root.getAttribute('data-allow-videos') !== 'false';
    const maxFiles = Number(root.getAttribute('data-max-files') || 10);
    const allowedImages = ['image/jpeg', 'image/png', 'image/webp'];
    const allowedVideos = ['video/mp4', 'video/webm', 'video/quicktime'];
    const allowedDocs = allowPdf ? ['application/pdf'] : [];
    const items = [];

    if (!dropzone || !fileInput || !previewGrid || !payloadWrap) {
        return;
    }

    const showError = (msg) => {
        if (!errorBox) {
            return;
        }
        errorBox.textContent = msg;
        errorBox.classList.toggle('d-none', !msg);
    };

    const handleFiles = (fileList) => {
        showError('');
        Array.from(fileList).forEach((file) => {
            if (items.length >= maxFiles) {
                showError(`Maximum ${maxFiles} files per upload.`);
                return;
            }
            const isImage = allowedImages.includes(file.type);
            const isVideo = allowedVideos.includes(file.type);
            const isPdf = allowedDocs.includes(file.type);

            if ((isImage && !allowPhotos) || (isVideo && !allowVideos)) {
                showError(`This file type is disabled in System Settings: ${file.name}.`);
                return;
            }

            if (!isImage && !isVideo && !isPdf) {
                const allowedLabel = allowPdf ? 'PDF, JPG, PNG, WEBP' : 'JPG, PNG, WEBP, MP4, WEBM, MOV';
                showError(`Unsupported file type: ${file.name}. Allowed: ${allowedLabel}.`);
                return;
            }

            if (isImage && file.size > maxImageBytes) {
                showError(`${file.name} exceeds ${maxImageBytes / 1048576} MB image limit.`);
                return;
            }

            if (isVideo && file.size > maxVideoBytes) {
                showError(`${file.name} exceeds ${maxVideoBytes / 1048576} MB video limit.`);
                return;
            }

            if (isPdf && file.size > maxDocBytes) {
                showError(`${file.name} exceeds ${maxDocBytes / 1048576} MB PDF limit.`);
                return;
            }

            const reader = new FileReader();
            reader.onload = (event) => {
                const entry = {
                    id: `${Date.now()}-${Math.random().toString(16).slice(2)}`,
                    name: file.name,
                    sizeLabel: formatBytes(file.size),
                    type: isPdf ? 'pdf' : (isImage ? 'photo' : 'video'),
                    mime: file.type,
                    base64: event.target.result,
                };
                items.push(entry);
                renderPreviews();
            };
            reader.readAsDataURL(file);
        });
    };

    const renderPreviews = () => {
        previewGrid.innerHTML = '';
        payloadWrap.innerHTML = '';

        items.forEach((item, index) => {
            const col = document.createElement('div');
            col.className = 'col-6 col-md-4 col-xl-3';

            let mediaHtml = `<video src="${item.base64}" controls preload="metadata"></video>`;
            if (item.type === 'photo') {
                mediaHtml = `<img src="${item.base64}" alt="${escapeAttr(item.name)}">`;
            } else if (item.type === 'pdf') {
                mediaHtml = `<div class="w-100 h-100 d-flex align-items-center justify-content-center text-danger"><i class="bi bi-file-earmark-pdf fs-1"></i></div>`;
            }

            col.innerHTML = `
                <div class="od-media-card border rounded-3 p-2 h-100 d-flex flex-column" style="background-color: var(--od-bg-surface);">
                    <div class="od-media-thumb mb-2">
                        ${mediaHtml}
                        <span class="badge bg-dark bg-opacity-75 position-absolute top-0 start-0 m-2 text-uppercase">${item.type}</span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between gap-2 mt-auto">
                        <div class="text-truncate small">
                            <div class="fw-semibold text-truncate">${escapeAttr(item.name)}</div>
                            <div class="text-muted" style="font-size: 0.7rem;">${item.sizeLabel}</div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-remove-id="${item.id}" aria-label="Remove media">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            `;

            previewGrid.appendChild(col);

            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = `media_base64[${index}][data]`;
            input.value = item.base64;
            payloadWrap.appendChild(input);

            const metaInput = document.createElement('input');
            metaInput.type = 'hidden';
            metaInput.name = `media_base64[${index}][type]`;
            metaInput.value = item.type;
            payloadWrap.appendChild(metaInput);

            const nameInput = document.createElement('input');
            nameInput.type = 'hidden';
            nameInput.name = `media_base64[${index}][name]`;
            nameInput.value = item.name;
            payloadWrap.appendChild(nameInput);

            const mimeInput = document.createElement('input');
            mimeInput.type = 'hidden';
            mimeInput.name = `media_base64[${index}][mime]`;
            mimeInput.value = item.mime;
            payloadWrap.appendChild(mimeInput);
        });
    };

    previewGrid.addEventListener('click', (event) => {
        const removeBtn = event.target.closest('[data-remove-id]');
        if (!removeBtn) {
            return;
        }
        const id = removeBtn.getAttribute('data-remove-id');
        const idx = items.findIndex((i) => i.id === id);
        if (idx !== -1) {
            items.splice(idx, 1);
            renderPreviews();
        }
    });

    dropzone.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', (e) => {
        handleFiles(e.target.files);
        fileInput.value = '';
    });

    dropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('is-dragover');
    });

    dropzone.addEventListener('dragleave', () => {
        dropzone.classList.remove('is-dragover');
    });

    dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('is-dragover');
        if (e.dataTransfer?.files?.length) {
            handleFiles(e.dataTransfer.files);
        }
    });
}

function formatBytes(bytes) {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1048576) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / 1048576).toFixed(2)} MB`;
}

function escapeAttr(val) {
    return String(val).replace(/[&<>"']/g, (c) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    }[c]));
}
