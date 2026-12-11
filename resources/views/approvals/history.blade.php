@extends('layouts.app')

@section('title', 'Approval History')

@section('content')
<x-page-header
    pretitle="Approvals"
    title="Approval History"
    subtitle="Reviewed site requests, demands, and utilizations with approver and timestamp."
    :count="count($entries)"
    :breadcrumbs="[
        ['label' => 'Approval Queue', 'url' => route('approvals.index')],
        ['label' => 'History']
    ]"
/>

<x-card :noPadding="true">
    <div class="od-table-wrap">
        <table class="table od-table" data-paginate>
            <thead>
                <tr>
                    <th>Record</th>
                    <th>Type</th>
                    <th>Site</th>
                    <th>Submitted By</th>
                    <th>Reviewed By</th>
                    <th>Reviewed At</th>
                    <th>Status</th>
                    <th class="text-end">Open</th>
                </tr>
            </thead>
            <tbody>
                @forelse($entries as $entry)
                    <tr>
                        <td>
                            <a href="{{ $entry['url'] }}" class="fw-semibold text-decoration-none">{{ $entry['code'] }}</a>
                            <div class="text-muted small text-truncate" style="max-width: 280px;">{{ $entry['title'] }}</div>
                            @if($entry['remarks'])
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $entry['remarks'] }}</div>
                            @endif
                        </td>
                        <td><span class="od-badge od-badge-neutral">{{ $entry['type'] }}</span></td>
                        <td>{{ $entry['site'] ?? '—' }}</td>
                        <td>{{ $entry['submitted_by'] ?? '—' }}</td>
                        <td>{{ $entry['reviewed_by'] ?? '—' }}</td>
                        <td class="text-nowrap small text-muted">{{ $entry['reviewed_at']?->format('M d, Y H:i') ?? '—' }}</td>
                        <td><x-status-badge :status="$entry['status']" /></td>
                        <td class="text-end"><a href="{{ $entry['url'] }}" class="btn btn-sm btn-light border">View</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-empty-state icon="bi-clock-history" title="No reviewed records yet" description="Approved and rejected operational records will appear here." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>
@endsection
