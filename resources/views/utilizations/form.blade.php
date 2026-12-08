@extends('layouts.app')

@section('title', $utilization ? 'Edit Utilization ' . $utilization['code'] : 'New Utilization')

@section('content')
@php
    $isEdit = $utilization !== null;
    $formAction = $isEdit ? route('utilizations.update', $utilization['id']) : route('utilizations.store');
    $breadcrumbs = [['label' => 'Utilizations', 'url' => route('utilizations.index')]];
    if ($isEdit) {
        $breadcrumbs[] = ['label' => $utilization['code'], 'url' => route('utilizations.show', $utilization['id'])];
    }
    $breadcrumbs[] = ['label' => $isEdit ? 'Edit' : 'New Utilization'];
@endphp

<x-page-header
    pretitle="ERP Linked Controls"
    :title="$isEdit ? 'Edit Utilization ' . $utilization['code'] : 'New Resource Utilization'"
    :subtitle="$isEdit ? 'Update utilization details and line items.' : 'Record site-level consumption against an approved demand.'"
    :breadcrumbs="$breadcrumbs"
/>

<form action="{{ $formAction }}" method="post" data-loading-form>
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif
    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-card title="Utilization Information" class="mb-3">
                <div class="od-form-section">
                    <h3>Demand Linkage &amp; Summary</h3>
                    <span class="text-muted small">Required fields marked *</span>
                </div>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="util_demand" class="form-label required">Linked Demand</label>
                        <select id="util_demand" name="demand_id" class="form-select" required>
                            <option value="">Select approved demand...</option>
                            @foreach($demands as $demand)
                                <option value="{{ $demand['id'] }}" @selected((string) old('demand_id', $utilization?->demand_id) === (string) $demand['id'])>
                                    {{ $demand['code'] }} — {{ $demand['site_name'] }} ({{ $demand['project_name'] }})
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Site and project are derived automatically from the demand.</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="util_date" class="form-label required">Utilization Date</label>
                        <input id="util_date" type="date" name="date" class="form-control" value="{{ old('date', $utilization?->getRawOriginal('date') ?? date('Y-m-d')) }}" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="util_amount" class="form-label required">Total Utilized (PKR)</label>
                        <input id="util_amount" type="number" step="any" min="0" name="total_amount" class="form-control tabular-nums" value="{{ old('total_amount', $utilization?->getRawOriginal('total_amount')) }}" required>
                        <div class="form-text">Overridden by the line-item total when items are added.</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="util_status" class="form-label required">Status</label>
                        <select id="util_status" name="status" class="form-select" required>
                            @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'closed' => 'Closed'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $utilization?->getRawOriginal('status') ?? 'pending') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="util_desc" class="form-label">Description</label>
                        <textarea id="util_desc" name="description" rows="3" class="form-control" maxlength="5000" placeholder="Utilization notes and justification...">{{ old('description', $utilization?->getRawOriginal('description')) }}</textarea>
                    </div>
                </div>
            </x-card>

            <x-card title="Utilization Line Items" subtitle="Optional itemized breakdown consumed against the demand.">
                <div data-item-rows>
                    <div class="d-flex flex-column gap-2 mb-2" data-item-list>
                        @foreach($items as $index => $item)
                            <div class="border rounded-3 p-3" style="background-color: var(--od-bg-subtle);" data-item-row data-item-index="{{ $index }}">
                                <div class="row g-2 align-items-end">
                                    <div class="col-12 col-md-3">
                                        <label class="form-label required">Demand Head</label>
                                        <input type="text" name="items[{{ $index }}][head]" class="form-control form-control-sm" value="{{ $item->getRawOriginal('head') }}" maxlength="190" required>
                                    </div>
                                    <div class="col-12 col-md-2">
                                        <label class="form-label">Vendor</label>
                                        <input type="text" name="items[{{ $index }}][vendor]" class="form-control form-control-sm" value="{{ $item->getRawOriginal('vendor') }}" maxlength="190">
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <label class="form-label">Date</label>
                                        <input type="date" name="items[{{ $index }}][date]" class="form-control form-control-sm" value="{{ $item->getRawOriginal('date') }}">
                                    </div>
                                    <div class="col-6 col-md-1">
                                        <label class="form-label required">Rate</label>
                                        <input type="number" step="any" min="0" name="items[{{ $index }}][rate]" class="form-control form-control-sm tabular-nums" value="{{ $item->getRawOriginal('rate') }}" required>
                                    </div>
                                    <div class="col-6 col-md-1">
                                        <label class="form-label required">Qty</label>
                                        <input type="number" step="any" min="0" name="items[{{ $index }}][quantity]" class="form-control form-control-sm tabular-nums" value="{{ $item->getRawOriginal('quantity') }}" required>
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <label class="form-label">Notes</label>
                                        <input type="text" name="items[{{ $index }}][description]" class="form-control form-control-sm" value="{{ $item->getRawOriginal('description') }}" maxlength="2000">
                                    </div>
                                    <div class="col-12 col-md-1 text-end">
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-remove-item-row title="Remove item">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <template data-item-row-template>
                        <div class="border rounded-3 p-3" style="background-color: var(--od-bg-subtle);" data-item-row>
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-3">
                                    <label class="form-label required">Demand Head</label>
                                    <input type="text" name="items[__INDEX__][head]" class="form-control form-control-sm" maxlength="190" required>
                                </div>
                                <div class="col-12 col-md-2">
                                    <label class="form-label">Vendor</label>
                                    <input type="text" name="items[__INDEX__][vendor]" class="form-control form-control-sm" maxlength="190">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label">Date</label>
                                    <input type="date" name="items[__INDEX__][date]" class="form-control form-control-sm">
                                </div>
                                <div class="col-6 col-md-1">
                                    <label class="form-label required">Rate</label>
                                    <input type="number" step="any" min="0" name="items[__INDEX__][rate]" class="form-control form-control-sm tabular-nums" required>
                                </div>
                                <div class="col-6 col-md-1">
                                    <label class="form-label required">Qty</label>
                                    <input type="number" step="any" min="0" name="items[__INDEX__][quantity]" class="form-control form-control-sm tabular-nums" required>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label">Notes</label>
                                    <input type="text" name="items[__INDEX__][description]" class="form-control form-control-sm" maxlength="2000">
                                </div>
                                <div class="col-12 col-md-1 text-end">
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-remove-item-row title="Remove item">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>

                    <button type="button" class="btn btn-sm btn-primary" data-add-item-row>
                        <i class="bi bi-plus-lg"></i> Add Line Item
                    </button>
                </div>
            </x-card>
        </div>

        <div class="col-12 col-lg-4">
            <div id="demandPreviewCard" class="d-none mb-3">
                <x-card title="Selected Demand" subtitle="Live preview of the linked demand">
                    <div id="demandPreviewBody"></div>
                </x-card>
            </div>

            <x-card title="Submission">
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary" data-loading-text="Saving Utilization...">
                        <i class="bi bi-check-lg"></i> {{ $isEdit ? 'Save Changes' : 'Create Utilization' }}
                    </button>
                    <a href="{{ $isEdit ? route('utilizations.show', $utilization['id']) : route('utilizations.index') }}" class="btn btn-light border">Cancel</a>
                </div>
            </x-card>
        </div>
    </div>
</form>
@endsection

@php
    $demandsJson = $demands->map(static fn ($demand): array => [
        'id' => $demand->id,
        'code' => $demand->code,
        'site_name' => $demand->site_name,
        'project_name' => $demand->project_name,
        'amount' => (float) $demand->amount,
        'approved_amount' => $demand->approved_amount === null ? null : (float) $demand->approved_amount,
        'wallet_amount' => (float) $demand->wallet_amount,
        'payment_mode' => $demand->payment_mode,
        'status' => $demand->status,
        'utilized' => (float) ($demand->utilized_sum ?? 0),
        'items' => $demand->items->map(static fn ($item): array => [
            'head' => $item->getRawOriginal('head'),
            'vendor' => $item->getRawOriginal('vendor'),
            'amount' => (float) $item->getRawOriginal('amount'),
        ])->values()->all(),
    ])->values();
@endphp

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const demands = @json($demandsJson);
    const select = document.getElementById('util_demand');
    const card = document.getElementById('demandPreviewCard');
    const body = document.getElementById('demandPreviewBody');
    if (!select || !card || !body) {
        return;
    }

    const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[ch]));
    const fmt = (value) => 'PKR ' + Number(value || 0).toLocaleString('en-US');

    const render = () => {
        const demand = demands.find((entry) => entry.id === parseInt(select.value, 10));
        if (!demand) {
            card.classList.add('d-none');
            return;
        }

        const balance = demand.approved_amount === null
            ? null
            : Math.max(0, demand.approved_amount - demand.utilized);

        const rows = (demand.items || []).map((item) => `
            <div class="d-flex justify-content-between small border-bottom py-1">
                <span>${esc(item.head)}${item.vendor ? ' <span class="text-muted">· ' + esc(item.vendor) + '</span>' : ''}</span>
                <span class="tabular-nums fw-semibold">${fmt(item.amount)}</span>
            </div>
        `).join('');

        body.innerHTML = `
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="font-mono-code fw-bold text-primary">${esc(demand.code)}</div>
                    <div class="fw-semibold small">${esc(demand.site_name)}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">${esc(demand.project_name)}</div>
                </div>
                <span class="badge ${demand.status === 'approved' ? 'bg-success' : 'bg-secondary'} text-uppercase">${esc(demand.status)}</span>
            </div>
            <dl class="row small gy-1 mb-2">
                <dt class="col-6 text-muted">Requested</dt>
                <dd class="col-6 text-end tabular-nums mb-0">${fmt(demand.amount)}</dd>
                <dt class="col-6 text-muted">Approved</dt>
                <dd class="col-6 text-end tabular-nums mb-0">${demand.approved_amount === null ? '—' : fmt(demand.approved_amount)}</dd>
                <dt class="col-6 text-muted">Already Utilized</dt>
                <dd class="col-6 text-end tabular-nums mb-0">${fmt(demand.utilized)}</dd>
                <dt class="col-6 text-muted">Remaining</dt>
                <dd class="col-6 text-end tabular-nums fw-bold mb-0 ${balance !== null && balance > 0 ? 'text-primary' : 'text-muted'}">${balance === null ? '—' : fmt(balance)}</dd>
                ${demand.payment_mode ? `<dt class="col-6 text-muted">Payment Mode</dt><dd class="col-6 text-end mb-0">${esc(demand.payment_mode)}</dd>` : ''}
            </dl>
            ${rows ? `<div class="border-top pt-2 mt-1" style="max-height: 180px; overflow-y: auto;">${rows}</div>` : ''}
        `;
        card.classList.remove('d-none');
    };

    select.addEventListener('change', render);
    render();
});
</script>
@endpush
