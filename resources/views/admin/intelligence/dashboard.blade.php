@extends('layouts.admin')

@section('title', 'Global Property Leads Intelligence')
@section('page_title', 'Global Property Leads Intelligence')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-white mb-1">Global Property Leads Intelligence</h4>
            <p class="text-secondary small mb-0">AI-extracted property leads, demand intelligence, duplicate detection &amp; multi-country analytics.</p>
        </div>
        <form method="GET" action="{{ route('admin.intel.dashboard') }}" class="d-flex gap-2 align-items-center flex-wrap">
            <input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm bg-dark text-light border-secondary" style="width:140px;">
            <input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm bg-dark text-light border-secondary" style="width:140px;">
            <button type="submit" class="btn btn-sm btn-warning fw-bold">Filter Dates</button>
            <a href="{{ route('admin.intel.export_demands') }}" class="btn btn-sm btn-outline-info">Export Demands</a>
        </form>
    </div>

    <!-- KPI CARDS -->
    <div class="row g-3 mb-4">
        @php
            $cards = [
                ['Total Property Records', $kpis['total_properties'], 'text-warning'],
                ['New Leads Today', $kpis['new_today'], 'text-info'],
                ['Total Agents', $kpis['total_agents'], 'text-white'],
                ['New Agents Today', $kpis['new_agents_today'], 'text-success'],
                ['Active Properties', $kpis['active_properties'], 'text-success'],
                ['For Sale', $kpis['for_sale'], 'text-warning'],
                ['For Rent', $kpis['for_rent'], 'text-info'],
                ['Wanted Leads', $kpis['wanted'], 'text-primary'],
                ['Duplicate Listings', $kpis['duplicates'], 'text-danger'],
                ['Price Changes', $kpis['price_changes'], 'text-warning'],
                ['Pending AI Reviews', $kpis['pending_reviews'], 'text-danger'],
            ];
        @endphp
        @foreach($cards as [$label, $val, $color])
            <div class="col-6 col-md-4 col-xl-2">
                <div class="stat-card h-100">
                    <div class="stat-label">{{ $label }}</div>
                    <div class="fs-4 fw-bold mt-1 {{ $color }}">{{ number_format($val) }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- INGEST RAW SCRAPED MESSAGE -->
    <div class="card bg-dark border-secondary mb-4">
        <div class="card-body">
            <h6 class="fw-bold text-warning mb-2"><i class="fa-solid fa-robot me-2"></i>Process Scraped Message into Intelligence Database</h6>
            <form method="POST" action="{{ route('admin.intel.ingest') }}">
                @csrf
                <textarea name="raw_message" rows="4" class="form-control bg-black text-light border-secondary mb-2"
                          placeholder="Paste scraped property advertisement (e.g. DHA Phase 7, Y-3601/18 @ 450 Lac Corner 26 Marla)..."></textarea>
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <button type="submit" class="btn btn-warning btn-sm fw-bold">
                        <i class="fa-solid fa-bolt me-1"></i> Queue &amp; Extract Intelligence
                    </button>
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.intel.search') }}" class="btn btn-outline-light btn-sm">Global Search</a>
                        <a href="{{ route('admin.intel.review') }}" class="btn btn-outline-warning btn-sm">AI Review Queue ({{ $kpis['pending_reviews'] }})</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- CHARTS -->
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card bg-dark border-secondary p-3 h-100">
                <h6 class="text-warning fw-bold mb-3">Properties by Society &amp; Phase</h6>
                <canvas id="intelSocietyChart" height="160"></canvas>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card bg-dark border-secondary p-3 h-100">
                <h6 class="text-warning fw-bold mb-3">Properties by Country &amp; City</h6>
                <canvas id="intelCountryChart" height="160"></canvas>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card bg-dark border-secondary p-3 h-100">
                <h6 class="text-warning fw-bold mb-3">New Leads Over Time &amp; Price Trends</h6>
                <canvas id="intelTrendChart" height="160"></canvas>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card bg-dark border-secondary p-3 h-100">
                <h6 class="text-warning fw-bold mb-3">Top Active Agents</h6>
                <div class="table-responsive">
                    <table class="table table-dark table-sm mb-0">
                        <thead><tr><th>Agent</th><th>Phone</th><th>Listings</th></tr></thead>
                        <tbody>
                            @forelse($topAgents as $a)
                                <tr>
                                    <td>{{ $a->name ?: '-' }}</td>
                                    <td>{{ $a->primary_phone ?: '-' }}</td>
                                    <td><span class="badge bg-warning text-dark">{{ $a->total_listings }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-secondary text-center">No agent activity recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    const societyData = @json($bySociety);
    const cityData = @json($byCity);
    const trendData = @json($leadsOverTime);

    new Chart(document.getElementById('intelSocietyChart'), {
        type: 'bar',
        data: {
            labels: societyData.map(x => x.label || 'Unknown'),
            datasets: [{ label: 'Properties', data: societyData.map(x => x.total), backgroundColor: '#f59e0b' }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });

    new Chart(document.getElementById('intelCountryChart'), {
        type: 'doughnut',
        data: {
            labels: cityData.map(x => x.label || 'Unknown'),
            datasets: [{ data: cityData.map(x => x.total), backgroundColor: ['#f59e0b','#38bdf8','#22c55e','#a855f7','#ef4444','#64748b'] }]
        }
    });

    new Chart(document.getElementById('intelTrendChart'), {
        type: 'line',
        data: {
            labels: trendData.map(x => x.day),
            datasets: [{ label: 'New Leads', data: trendData.map(x => x.total), borderColor: '#38bdf8', tension: 0.3 }]
        }
    });
</script>
@endpush
