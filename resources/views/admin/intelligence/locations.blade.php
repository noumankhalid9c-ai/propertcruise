@extends('layouts.admin')

@section('title', 'Global Location Management')
@section('page_title', 'Global Location Hierarchy')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold text-white mb-0">Global Hierarchical Locations</h4>
            <small class="text-secondary">Country → State/Province → City → Society/Community → Phase → Block</small>
        </div>
        <form method="POST" action="{{ route('admin.intel.locations.verify_all') }}">
            @csrf
            <button class="btn btn-sm btn-success">Verify All Pending Locations ({{ array_sum($unverified) }})</button>
        </form>
    </div>

    <div class="card bg-dark border-secondary p-3 mb-4">
        <h6 class="text-warning fw-bold mb-2">Add Location Node</h6>
        <form method="POST" action="{{ route('admin.intel.locations.store') }}" class="row g-2">
            @csrf
            <div class="col-md-2">
                <select name="level" class="form-select form-select-sm bg-black text-light border-secondary">
                    <option value="country">Country</option>
                    <option value="state">State / Province</option>
                    <option value="city">City</option>
                    <option value="society">Society / Community</option>
                    <option value="phase">Phase</option>
                    <option value="block">Block</option>
                </select>
            </div>
            <div class="col-md-3"><input type="text" name="name" placeholder="Location Name" class="form-control form-control-sm bg-black text-light border-secondary" required></div>
            <div class="col-md-2"><input type="number" name="parent_id" placeholder="Parent ID (if applicable)" class="form-control form-control-sm bg-black text-light border-secondary"></div>
            <div class="col-md-2"><input type="text" name="currency_code" placeholder="Currency (PKR/AED)" class="form-control form-control-sm bg-black text-light border-secondary"></div>
            <div class="col-md-2"><button type="submit" class="btn btn-sm btn-warning fw-bold w-100">Add Location</button></div>
        </form>
    </div>

    <div class="row g-3">
        @foreach($countries as $country)
            <div class="col-lg-6">
                <div class="card bg-dark border-secondary p-3 h-100">
                    <h6 class="text-warning fw-bold mb-2">
                        #{{ $country->id }} {{ $country->name }} ({{ $country->currency_code }})
                        @if(!$country->is_verified)<span class="badge bg-danger ms-1">Unverified</span>@endif
                    </h6>
                    @foreach($country->cities as $city)
                        <div class="ms-2 mb-2">
                            <div class="fw-semibold text-info">City #{{ $city->id }}: {{ $city->name }}</div>
                            @foreach($city->societies as $society)
                                <div class="ms-3 small text-light">
                                    • Society #{{ $society->id }}: <strong>{{ $society->name }}</strong>
                                    ({{ $society->phases->count() }} phases)
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
