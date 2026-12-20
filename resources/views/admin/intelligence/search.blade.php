@extends('layouts.admin')

@section('title', 'Global Property Search')
@section('page_title', 'Global Property Search & Intelligence')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="fw-bold text-white mb-0">Global Property Intelligence Search</h4>
            <small class="text-secondary">Multi-country, multi-society searchable property database with historical demand tracking.</small>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <form method="POST" action="{{ route('admin.intel.import') }}" enctype="multipart/form-data" class="d-flex gap-1 align-items-center">
                @csrf
                <input type="file" name="csv_file" accept=".csv,.txt" class="form-control form-control-sm bg-dark text-light border-secondary" style="width:190px;" required>
                <button type="submit" class="btn btn-sm btn-outline-info">Import CSV</button>
            </form>
            <a href="{{ route('admin.intel.export_properties', request()->query()) }}" class="btn btn-sm btn-warning fw-bold">Export Filtered Excel/CSV</a>
        </div>
    </div>

    <!-- SAVED SEARCHES -->
    @if($savedSearches->isNotEmpty())
        <div class="mb-3 d-flex gap-2 flex-wrap align-items-center">
            <span class="small text-secondary">Saved Searches:</span>
            @foreach($savedSearches as $ss)
                <a href="{{ route('admin.intel.search', $ss->filters) }}" class="badge bg-dark border border-warning text-warning text-decoration-none px-2 py-1">{{ $ss->name }}</a>
            @endforeach
        </div>
    @endif

    <!-- MULTI-FILTER FORM -->
    <form method="GET" action="{{ route('admin.intel.search') }}" class="card bg-dark border-secondary p-3 mb-3">
        <div class="row g-2">
            <div class="col-md-2"><select name="country_id" class="form-select form-select-sm bg-black text-light border-secondary"><option value="">All Countries</option>@foreach($filters['countries'] as $c)<option value="{{ $c->id }}" {{ request('country_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="state_id" class="form-select form-select-sm bg-black text-light border-secondary"><option value="">All States</option>@foreach($filters['states'] as $s)<option value="{{ $s->id }}" {{ request('state_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="city_id" class="form-select form-select-sm bg-black text-light border-secondary"><option value="">All Cities</option>@foreach($filters['cities'] as $c)<option value="{{ $c->id }}" {{ request('city_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="society_id" class="form-select form-select-sm bg-black text-light border-secondary"><option value="">All Societies</option>@foreach($filters['societies'] as $s)<option value="{{ $s->id }}" {{ request('society_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="phase_id" class="form-select form-select-sm bg-black text-light border-secondary"><option value="">All Phases</option>@foreach($filters['phases'] as $p)<option value="{{ $p->id }}" {{ request('phase_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="block_id" class="form-select form-select-sm bg-black text-light border-secondary"><option value="">All Blocks</option>@foreach($filters['blocks'] as $b)<option value="{{ $b->id }}" {{ request('block_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>@endforeach</select></div>

            <div class="col-md-2"><input type="text" name="plot_number" value="{{ request('plot_number') }}" placeholder="Plot No." class="form-control form-control-sm bg-black text-light border-secondary"></div>
            <div class="col-md-2"><input type="text" name="size" value="{{ request('size') }}" placeholder="Size (e.g. 1 Kanal)" class="form-control form-control-sm bg-black text-light border-secondary"></div>
            <div class="col-md-2"><input type="number" name="min_price" value="{{ request('min_price') }}" placeholder="Min Normalized Price" class="form-control form-control-sm bg-black text-light border-secondary"></div>
            <div class="col-md-2"><input type="number" name="max_price" value="{{ request('max_price') }}" placeholder="Max Normalized Price" class="form-control form-control-sm bg-black text-light border-secondary"></div>
            <div class="col-md-2"><select name="currency" class="form-select form-select-sm bg-black text-light border-secondary"><option value="">All Currencies</option>@foreach(['PKR','AED','USD','GBP'] as $cur)<option value="{{ $cur }}" {{ request('currency') === $cur ? 'selected' : '' }}>{{ $cur }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="intent" class="form-select form-select-sm bg-black text-light border-secondary"><option value="">Sale / Rent / Wanted</option><option value="sale" {{ request('intent')==='sale'?'selected':'' }}>For Sale</option><option value="rent" {{ request('intent')==='rent'?'selected':'' }}>For Rent</option><option value="wanted" {{ request('intent')==='wanted'?'selected':'' }}>Wanted</option></select></div>

            <div class="col-md-2"><select name="is_corner" class="form-select form-select-sm bg-black text-light border-secondary"><option value="">Corner (Any)</option><option value="1" {{ request('is_corner')==='1'?'selected':'' }}>Corner Only</option><option value="0" {{ request('is_corner')==='0'?'selected':'' }}>Non-Corner</option></select></div>
            <div class="col-md-2"><select name="possession_status" class="form-select form-select-sm bg-black text-light border-secondary"><option value="">Possession (Any)</option><option value="possession" {{ request('possession_status')==='possession'?'selected':'' }}>Possession</option><option value="non_possession" {{ request('possession_status')==='non_possession'?'selected':'' }}>Non-Possession</option></select></div>
            <div class="col-md-2"><select name="agent_id" class="form-select form-select-sm bg-black text-light border-secondary"><option value="">All Agents</option>@foreach($filters['agents'] as $a)<option value="{{ $a->id }}" {{ request('agent_id') == $a->id ? 'selected' : '' }}>{{ $a->name ?: $a->primary_phone }}</option>@endforeach</select></div>
            <div class="col-md-2"><input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm bg-black text-light border-secondary"></div>
            <div class="col-md-2"><input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm bg-black text-light border-secondary"></div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-warning btn-sm fw-bold flex-grow-1">Search</button>
                <a href="{{ route('admin.intel.search') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
            </div>
        </div>
    </form>

    <!-- RESULTS TABLE -->
    <div class="card bg-dark border-secondary">
        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle mb-0" style="font-size:0.82rem;">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Location</th>
                        <th>Plot / Type</th>
                        <th>Size</th>
                        <th>Intent</th>
                        <th>Latest Demand</th>
                        <th>Features</th>
                        <th>Agents</th>
                        <th>Review</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($properties as $p)
                        <tr>
                            <td>{{ $p->id }}</td>
                            <td>
                                <div class="fw-semibold text-white">{{ $p->society?->name ?? '-' }} {{ $p->phase?->name ?? '' }} {{ $p->block ? 'Block '.$p->block->name : '' }}</div>
                                <small class="text-secondary">{{ $p->city?->name ?? '-' }}, {{ $p->country?->name ?? '-' }}</small>
                            </td>
                            <td><span class="fw-bold text-warning">{{ $p->plot_number ?: '-' }}</span> <small class="text-secondary">{{ $p->property_type }}</small></td>
                            <td>{{ $p->size_raw ?: '-' }}</td>
                            <td><span class="badge bg-info bg-opacity-25 text-info text-uppercase">{{ $p->intent }}</span></td>
                            <td class="fw-bold text-warning">{{ $p->latest_demand_normalized ? number_format((float)$p->latest_demand_normalized) . ' ' . $p->latest_currency : '-' }}</td>
                            <td>
                                @if($p->features?->is_corner)<span class="badge bg-warning text-dark">Corner</span>@endif
                                @if($p->features?->possession_status === 'possession')<span class="badge bg-success">Possession</span>@endif
                            </td>
                            <td>{{ $p->agents->count() }}</td>
                            <td><span class="badge bg-secondary">{{ $p->review_status }}</span></td>
                            <td><a href="{{ route('admin.intel.property_show', $p->id) }}" class="btn btn-sm btn-outline-warning">Details</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center py-4 text-secondary">No property intelligence records matched your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $properties->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection
