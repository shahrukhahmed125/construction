@props([
    'sites' => [],
    'fixedSiteId' => null,
    'modalId' => 'progressUpdateModal',
    'stageOptions' => null,
])

@php
    $siteRows = collect($sites)->map(fn (array $site): array => [
        'id' => $site['id'],
        'code' => $site['code'],
        'name' => $site['name'],
        'stages' => collect($site['stages'] ?? [])->mapWithKeys(fn (array $stage, string $key): array => [
            $key => ['status' => $stage['status'] ?? 'not_started', 'progress' => (int) ($stage['progress'] ?? 0), 'label' => $stage['label'] ?? $key],
        ])->all(),
    ])->values();

    $stageOptions = $stageOptions ?? \App\Models\SiteStage::configuredStages();
    $orderedStages = collect($stageOptions)
        ->map(fn ($meta, string $key): array => [
            'key' => $key,
            'label' => is_array($meta) ? ($meta['label'] ?? $key) : (string) $meta,
            'order' => is_array($meta) ? (int) ($meta['order'] ?? 0) : 0,
        ])
        ->sortBy('order')
        ->values();
@endphp

<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold fs-6">Update Construction Stage</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('stages.update') }}" method="post" data-loading-form>
                @csrf
                <div class="modal-body">
                    @if($fixedSiteId !== null)
                        <input type="hidden" name="site_id" value="{{ $fixedSiteId }}">
                        @php $fixedSite = $siteRows->firstWhere('id', $fixedSiteId); @endphp
                        <div class="alert alert-light border small mb-3">
                            Updating progress for <strong>{{ $fixedSite['code'] ?? '' }} — {{ $fixedSite['name'] ?? '' }}</strong>
                        </div>
                    @else
                        <div class="mb-3">
                            <label class="form-label required" for="{{ $modalId }}_site">Construction Site</label>
                            @php
                                $selProgressSiteId = old('site_id');
                                $selProgressSite = $selProgressSiteId ? collect($siteRows)->firstWhere('id', (int) $selProgressSiteId) : null;
                            @endphp
                            <select id="{{ $modalId }}_site" name="site_id" class="form-select" data-remote="sites" required>
                                <option value="">Select site...</option>
                                @if($selProgressSite)
                                    <option value="{{ $selProgressSite['id'] }}" selected>{{ $selProgressSite['code'] }} — {{ $selProgressSite['name'] }}</option>
                                @endif
                            </select>
                        </div>
                    @endif
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label required" for="{{ $modalId }}_stage">Stage</label>
                            <select id="{{ $modalId }}_stage" name="stage" class="form-select" required>
                                @foreach($orderedStages as $stageOption)
                                    <option value="{{ $stageOption['key'] }}">{{ $stageOption['order'] }}. {{ $stageOption['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required" for="{{ $modalId }}_status">Status</label>
                            <select id="{{ $modalId }}_status" name="status" class="form-select" required>
                                <option value="not_started">Not Started</option>
                                <option value="in_progress" selected>In Progress</option>
                                <option value="under_review">Under Review</option>
                                <option value="approved">Approved</option>
                                <option value="completed">Completed</option>
                                <option value="on_hold">On Hold</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="{{ $modalId }}_progress">Completion Percentage (%)</label>
                        <input id="{{ $modalId }}_progress" type="number" name="progress" class="form-control" min="0" max="100" value="0" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="{{ $modalId }}_remarks">Authorization Remarks</label>
                        <textarea id="{{ $modalId }}_remarks" name="remarks" class="form-control" rows="3" maxlength="2000" placeholder="Enter milestone verification or review remarks..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" data-loading-text="Saving...">Save Stage Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modalEl = document.getElementById(@json($modalId));
    if (!modalEl) {
        return;
    }

    const sites = @json($siteRows);
    const siteSelect = modalEl.querySelector('select[name="site_id"]');
    const stageSelect = modalEl.querySelector('select[name="stage"]');
    const statusSelect = modalEl.querySelector('select[name="status"]');
    const progressInput = modalEl.querySelector('input[name="progress"]');
    const fixedSiteId = @json($fixedSiteId);

    const currentSiteId = () => {
        if (fixedSiteId !== null) {
            return fixedSiteId;
        }
        return parseInt(siteSelect?.value || '0', 10);
    };

    const fillStageDefaults = () => {
        const site = sites.find((entry) => entry.id === currentSiteId());
        const stage = site?.stages?.[stageSelect.value];
        if (stage) {
            statusSelect.value = stage.status;
            progressInput.value = stage.progress;
        }
    };

    modalEl.addEventListener('show.bs.modal', (event) => {
        const related = event.relatedTarget;
        const triggerSiteId = related?.getAttribute('data-site-id');
        const triggerSiteLabel = related?.getAttribute('data-site-label');
        const triggerStageKey = related?.getAttribute('data-stage-key');

        if (siteSelect && triggerSiteId) {
            const hasOption = [...siteSelect.options].some((option) => option.value === String(triggerSiteId));
            if (!hasOption) {
                siteSelect.add(new Option(triggerSiteLabel || `Site #${triggerSiteId}`, String(triggerSiteId), true, true));
            }
            siteSelect.value = String(triggerSiteId);
            if (window.jQuery) {
                jQuery(siteSelect).trigger('change');
            }
        }
        if (stageSelect && triggerStageKey && [...stageSelect.options].some((option) => option.value === triggerStageKey)) {
            stageSelect.value = triggerStageKey;
        }
        fillStageDefaults();
    });

    stageSelect?.addEventListener('change', fillStageDefaults);
    if (siteSelect) {
        if (window.jQuery) {
            jQuery(siteSelect).on('change', fillStageDefaults);
        } else {
            siteSelect.addEventListener('change', fillStageDefaults);
        }
    }
});
</script>
