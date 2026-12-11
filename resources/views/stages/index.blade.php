@extends('layouts.app')

@section('title', 'Construction Stages')

@section('content')
<x-page-header
    pretitle="Planning & Workflow"
    title="Construction Stages"
    subtitle="Track 2D Design, 3D Design, Bill of Quantities (BOQ), and Construction stages with transition history."
    :count="count($siteStageCards)"
    :breadcrumbs="[['label' => 'Construction Stages']]"
>
    <x-slot:actions>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#updateStageModal">
            <i class="bi bi-pencil-square"></i> Update Stage Progress
        </button>
    </x-slot:actions>
</x-page-header>

{{-- Site Stage Matrix --}}
<div class="d-flex flex-column gap-3 mb-4">
    @forelse($siteStageCards as $siteCard)
        <x-card :title="$siteCard['site_name'] . ' (' . $siteCard['site_code'] . ')'" :subtitle="'ERP Project: ' . $siteCard['project_name']">
            <x-slot:actions>
                <a href="{{ route('sites.show', $siteCard['site_id']) }}" class="btn btn-sm btn-light border">Open Site</a>
            </x-slot:actions>
            <x-stage-stepper :stages="$siteCard['stages']" />
        </x-card>
    @empty
        <x-card>
            <x-empty-state icon="bi-diagram-3" title="No stage records" description="Construction stages for active sites will appear here." />
        </x-card>
    @endforelse
</div>

{{-- Stage Transition History --}}
<x-card title="Stage Transition History" subtitle="Immutable audit log of stage status and completion updates" :noPadding="true">
    <div class="od-table-wrap">
        <table class="table od-table" data-paginate>
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Site</th>
                    <th>Stage</th>
                    <th>Transition</th>
                    <th>Progress</th>
                    <th>Authorized By</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stageHistory as $history)
                    <tr>
                        <td class="text-nowrap small text-muted">{{ $history['created_at'] }}</td>
                        <td class="fw-medium">{{ $history['site_name'] }}</td>
                        <td><span class="od-badge od-badge-neutral">{{ $history['stage_label'] }}</span></td>
                        <td>
                            <x-status-badge :status="$history['from_status']" />
                            <i class="bi bi-arrow-right mx-1 text-muted"></i>
                            <x-status-badge :status="$history['to_status']" />
                        </td>
                        <td class="tabular-nums">{{ $history['from_progress'] }}% &rarr; <strong>{{ $history['to_progress'] }}%</strong></td>
                        <td>{{ $history['actor'] }}</td>
                        <td class="text-secondary small">{{ $history['remarks'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-empty-state icon="bi-clock-history" title="No stage changes recorded" description="Stage transition records will appear here once updates occur." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>

{{-- Update Stage Modal --}}
<div class="modal fade" id="updateStageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold fs-6">Update Construction Stage</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('stages.update') }}" method="post" data-loading-form>
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label required">Construction Site</label>
                        @php $selStageSiteId = old('site_id'); $selStageSite = $selStageSiteId ? collect($siteStageCards)->firstWhere('site_id', (int) $selStageSiteId) : null; @endphp
                        <select name="site_id" class="form-select" data-remote="sites" required>
                            <option value="">Select site...</option>
                            @if($selStageSite)
                                <option value="{{ $selStageSite['site_id'] }}" selected>{{ $selStageSite['site_code'] }} — {{ $selStageSite['site_name'] }}</option>
                            @endif
                        </select>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label required">Stage</label>
                            <select name="stage" class="form-select" required>
                                <option value="2d_design">1. 2D Design</option>
                                <option value="3d_design">2. 3D Design</option>
                                <option value="boq">3. Bill of Quantities (BOQ)</option>
                                <option value="construction">4. Construction</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">Status</label>
                            <select name="status" class="form-select" required>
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
                        <label class="form-label">Completion Percentage (%)</label>
                        <input type="number" name="progress" class="form-control" min="0" max="100" value="65" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Authorization Remarks</label>
                        <textarea name="remarks" class="form-control" rows="3" maxlength="2000" placeholder="Enter milestone verification or review remarks..."></textarea>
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
@endsection
