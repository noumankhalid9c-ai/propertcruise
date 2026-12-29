@extends('layouts.admin')

@section('title', 'DHA Location Registry')
@section('page_title', 'DHA Master Location Registry')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold text-white mb-0">DHA Lahore Master Location Registry</h4>
            <small class="text-secondary">Database-driven Phases, Subprojects, Commercial Areas, Blocks, and Aliases used by the Magic Tool.</small>
        </div>
        <a href="{{ route('admin.parser.index') }}" class="btn btn-sm btn-warning fw-bold">Back to Magic Tool</a>
    </div>

    <div class="card bg-dark border-secondary p-3 mb-4">
        <h6 class="text-warning fw-bold mb-2">Add Phase, Subproject, or Block</h6>
        <form method="POST" action="{{ route('admin.parser.locations.store') }}" class="row g-2">
            @csrf
            <div class="col-md-2">
                <select name="level" class="form-select form-select-sm bg-black text-light border-secondary">
                    <option value="block">Block / Sector</option>
                    <option value="subproject">Subproject</option>
                    <option value="phase">Phase</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="dha_phase_id" class="form-select form-select-sm bg-black text-light border-secondary">
                    <option value="">Parent Phase...</option>
                    @foreach($phases as $ph)
                        <option value="{{ $ph->id }}">{{ $ph->canonical_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input type="text" name="code" placeholder="Code (e.g. Z3, CCA4)" class="form-control form-control-sm bg-black text-light border-secondary"></div>
            <div class="col-md-2"><input type="text" name="name" placeholder="Canonical Name" class="form-control form-control-sm bg-black text-light border-secondary" required></div>
            <div class="col-md-2">
                <select name="category" class="form-select form-select-sm bg-black text-light border-secondary">
                    <option value="residential">Residential</option>
                    <option value="commercial">Commercial</option>
                    <option value="extension">Extension</option>
                    <option value="sector">Sector</option>
                </select>
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-sm btn-warning fw-bold w-100">Save Location</button></div>
            <div class="col-12"><input type="text" name="aliases" placeholder="Comma-separated aliases (e.g. phase 9 prism, 9 prism, prism 9)" class="form-control form-control-sm bg-black text-light border-secondary"></div>
        </form>
    </div>

    <div class="row g-3">
        @foreach($phases as $ph)
            <div class="col-lg-6">
                <div class="card bg-dark border-secondary p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="text-warning fw-bold mb-0">{{ $ph->canonical_name }} <span class="badge bg-secondary">{{ $ph->code }}</span></h6>
                        <small class="text-secondary">{{ implode(', ', $ph->aliases ?? []) }}</small>
                    </div>
                    @if($ph->subprojects->isNotEmpty())
                        <div class="mb-2 small">
                            <strong class="text-info">Subprojects:</strong>
                            @foreach($ph->subprojects as $sub)
                                <span class="badge bg-dark border border-info text-info me-1">{{ $sub->canonical_name }}</span>
                            @endforeach
                        </div>
                    @endif
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($ph->blocks as $blk)
                            <form method="POST" action="{{ route('admin.parser.locations.toggle_block', $blk->id) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-xs px-2 py-0 btn-{{ $blk->is_active ? ($blk->category === 'commercial' ? 'warning' : 'outline-light') : 'outline-secondary' }}" style="font-size:0.72rem;">
                                    {{ $blk->code }}
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
