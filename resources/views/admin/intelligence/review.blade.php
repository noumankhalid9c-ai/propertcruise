@extends('layouts.admin')

@section('title', 'AI Processing & Review Queue')
@section('page_title', 'AI Processing & Review Queue')

@section('content')
<div class="container-fluid px-0">
    <h4 class="fw-bold text-white mb-3">AI Processing, Review &amp; Duplicate Resolution</h4>

    <!-- DUPLICATE CANDIDATES -->
    @if($duplicateCandidates->isNotEmpty())
        <div class="card bg-dark border-warning p-3 mb-4">
            <h6 class="text-warning fw-bold mb-2">Ambiguous Duplicate Candidates ({{ $duplicateCandidates->count() }})</h6>
            <div class="table-responsive">
                <table class="table table-dark table-sm align-middle mb-0">
                    <thead><tr><th>Primary Property</th><th>Candidate Duplicate</th><th>Confidence</th><th>Reasons</th><th>Action</th></tr></thead>
                    <tbody>
                        @foreach($duplicateCandidates as $dc)
                            <tr>
                                <td>#{{ $dc->primary_property_id }} ({{ $dc->primaryProperty?->society?->name }} {{ $dc->primaryProperty?->phase?->name }} {{ $dc->primaryProperty?->plot_number }})</td>
                                <td>#{{ $dc->duplicate_property_id }} ({{ $dc->duplicateProperty?->society?->name }} {{ $dc->duplicateProperty?->phase?->name }} {{ $dc->duplicateProperty?->plot_number }})</td>
                                <td><span class="badge bg-warning text-dark">{{ $dc->confidence_score }}%</span></td>
                                <td>{{ implode(', ', $dc->match_reasons ?? []) }}</td>
                                <td class="d-flex gap-1">
                                    <form method="POST" action="{{ route('admin.intel.resolve_duplicate', $dc->id) }}">@csrf<input type="hidden" name="decision" value="merge"><button class="btn btn-sm btn-success">Merge</button></form>
                                    <form method="POST" action="{{ route('admin.intel.resolve_duplicate', $dc->id) }}">@csrf<input type="hidden" name="decision" value="separate"><button class="btn btn-sm btn-outline-light">Separate</button></form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- PENDING REVIEW PROPERTIES -->
    <div class="card bg-dark border-secondary p-3 mb-4">
        <h6 class="text-warning fw-bold mb-3">Properties Requiring Review ({{ $pendingProperties->total() }})</h6>
        <div class="table-responsive">
            <table class="table table-dark table-sm align-middle mb-0" style="font-size:0.82rem;">
                <thead><tr><th>#</th><th>Original Message</th><th>Extracted Location &amp; Plot</th><th>Confidence</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse($pendingProperties as $p)
                        <tr>
                            <td>#{{ $p->id }}</td>
                            <td style="max-width:300px;" class="small text-secondary">{{ \Illuminate\Support\Str::limit($p->sourceMessage?->raw_message ?? '', 120) }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.intel.review_action', $p->id) }}" class="d-flex gap-1 flex-wrap align-items-center">
                                    @csrf
                                    <input type="text" name="plot_number" value="{{ $p->plot_number }}" placeholder="Plot" class="form-control form-control-sm bg-black text-light border-secondary" style="width:100px;">
                                    <input type="text" name="size_raw" value="{{ $p->size_raw }}" placeholder="Size" class="form-control form-control-sm bg-black text-light border-secondary" style="width:100px;">
                                    <button name="action" value="edit" class="btn btn-sm btn-warning">Save &amp; Approve</button>
                                    <button name="action" value="approve" class="btn btn-sm btn-success">Approve</button>
                                    <button name="action" value="reject" class="btn btn-sm btn-danger">Reject</button>
                                </form>
                            </td>
                            <td><span class="badge bg-warning text-dark">{{ $p->confidence_score }}%</span></td>
                            <td>
                                @if($p->source_message_id)
                                    <form method="POST" action="{{ route('admin.intel.reprocess', $p->source_message_id) }}">@csrf<button class="btn btn-sm btn-outline-info">Reprocess</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-3">No properties pending review.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-2">{{ $pendingProperties->links('pagination::bootstrap-5') }}</div>
    </div>

    <!-- EXTRACTION LOGS -->
    <div class="card bg-dark border-secondary p-3">
        <h6 class="text-warning fw-bold mb-2">Recent AI Extraction Logs</h6>
        <div class="table-responsive">
            <table class="table table-dark table-sm mb-0" style="font-size:0.8rem;">
                <thead><tr><th>Time</th><th>Engine</th><th>Status</th><th>Duration</th><th>Error</th></tr></thead>
                <tbody>
                    @foreach($extractionLogs as $log)
                        <tr>
                            <td>{{ $log->created_at->format('d M H:i:s') }}</td>
                            <td>{{ $log->engine }}</td>
                            <td><span class="badge bg-{{ $log->status === 'success' ? 'success' : ($log->status === 'warning' ? 'warning' : 'danger') }}">{{ $log->status }}</span></td>
                            <td>{{ $log->processing_ms }} ms</td>
                            <td class="text-danger small">{{ $log->error_message ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
