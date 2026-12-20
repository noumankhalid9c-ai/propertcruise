@extends('layouts.admin')

@section('title', 'Platform Operational Settings & Integrations — Property Cruise Super Admin')

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="fa-solid fa-sliders text-primary me-2"></i>Platform Settings & Gateway Integrations</h2>
            <p class="text-secondary mb-0">Global SaaS configurations, SLA thresholds, and live third-party integration statuses.</p>
        </div>
        <a href="/admin" class="btn btn-outline-light rounded-pill"><i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboard</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 mb-4" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- 1. Platform Operational Configuration -->
        <div class="col-lg-6">
            <div class="admin-card h-100">
                <h4 class="fw-bold mb-3"><i class="fa-solid fa-gear text-info me-2"></i>Platform Operations & SLA Policies</h4>
                <form action="/admin/settings" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label text-secondary fw-semibold">Platform Brand Name</label>
                        <input type="text" name="platform_name" class="form-control bg-dark text-white border-secondary" value="{{ old('platform_name', $platformSettings['platform_name']) }}" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-secondary fw-semibold">Lead First-Response SLA (Hours)</label>
                            <input type="number" name="lead_sla_hours" class="form-control bg-dark text-white border-secondary" value="{{ old('lead_sla_hours', $platformSettings['lead_sla_hours']) }}" min="1" max="72" required>
                            <small class="text-secondary">Triggers alerts if an agency doesn't contact lead within this window.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary fw-semibold">Listing Lifetime (Days)</label>
                            <input type="number" name="property_expiry_days" class="form-control bg-dark text-white border-secondary" value="{{ old('property_expiry_days', $platformSettings['property_expiry_days']) }}" min="7" max="365" required>
                            <small class="text-secondary">Properties expire and unpublish automatically after this duration.</small>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label text-secondary fw-semibold">Support Email</label>
                            <input type="email" name="support_email" class="form-control bg-dark text-white border-secondary" value="{{ old('support_email', $platformSettings['support_email']) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary fw-semibold">Support Helpline</label>
                            <input type="text" name="support_phone" class="form-control bg-dark text-white border-secondary" value="{{ old('support_phone', $platformSettings['support_phone']) }}" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-floppy-disk me-2"></i>Save Operational Settings</button>
                </form>
            </div>
        </div>

        <!-- 2. Payment Gateway Architecture Status -->
        <div class="col-lg-6">
            <div class="admin-card h-100">
                <h4 class="fw-bold mb-3"><i class="fa-solid fa-credit-card text-warning me-2"></i>Payment Gateway Architecture</h4>
                <p class="text-secondary small mb-3">Gateway connections are verified cryptographically. Awaiting configuration indicators show pending live API keys in <code>.env</code>.</p>

                <div class="d-flex flex-column gap-3">
                    @foreach($gatewayStatuses as $key => $gw)
                        <div class="p-3 rounded-3 border border-secondary" style="background: rgba(15, 23, 42, 0.6);">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <h6 class="fw-bold text-white mb-0">{{ $gw['name'] }}</h6>
                                @if($gw['status'] === 'active')
                                    <span class="badge bg-success rounded-pill px-2 py-1"><i class="fa-solid fa-check me-1"></i>Active / Configured</span>
                                @else
                                    <span class="badge bg-warning text-dark rounded-pill px-2 py-1"><i class="fa-solid fa-triangle-exclamation me-1"></i>Awaiting Credentials</span>
                                @endif
                            </div>
                            <p class="text-secondary small mb-2">{{ $gw['documentation'] }}</p>
                            @if(!empty($gw['required_env']))
                                <div class="small text-muted">
                                    <span class="text-info">Required Variables:</span>
                                    @foreach($gw['required_env'] as $var)
                                        <code class="text-secondary me-1">{{ $var }}</code>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- 3. WhatsApp Meta Cloud API Status -->
        <div class="col-lg-6">
            <div class="admin-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="fw-bold mb-0"><i class="fa-brands fa-whatsapp text-success me-2"></i>Official Meta WhatsApp Cloud API</h4>
                    @if($whatsappStatus['is_configured'])
                        <span class="badge bg-success rounded-pill px-3 py-2"><i class="fa-solid fa-circle-check me-1"></i>Connected</span>
                    @else
                        <span class="badge bg-secondary rounded-pill px-3 py-2"><i class="fa-solid fa-key me-1"></i>Awaiting Production WABA Key</span>
                    @endif
                </div>
                <p class="text-secondary small mb-3">{{ $whatsappStatus['documentation'] }}</p>

                <div class="p-3 rounded-3 border border-secondary mb-3" style="background: rgba(15, 23, 42, 0.6);">
                    <div class="row g-2 small">
                        <div class="col-sm-4 text-secondary">Provider:</div>
                        <div class="col-sm-8 text-white font-monospace">{{ $whatsappStatus['provider'] }}</div>
                        <div class="col-sm-4 text-secondary">Webhook URL:</div>
                        <div class="col-sm-8 text-info font-monospace">{{ $whatsappStatus['webhook_url'] }}</div>
                        <div class="col-sm-4 text-secondary">Phone Number ID:</div>
                        <div class="col-sm-8 text-white font-monospace">{{ $whatsappStatus['phone_number_id'] ?? 'Not set in .env' }}</div>
                    </div>
                </div>

                <div class="small text-muted">
                    <span class="text-info">Environment Keys:</span>
                    @foreach($whatsappStatus['required_env'] as $envKey)
                        <code class="text-secondary me-1">{{ $envKey }}</code>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- 4. SMS Telco Gateway Status -->
        <div class="col-lg-6">
            <div class="admin-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="fw-bold mb-0"><i class="fa-solid fa-comment-sms text-info me-2"></i>Pakistani Telco SMS Gateway</h4>
                    @if($smsStatus['is_configured'])
                        <span class="badge bg-success rounded-pill px-3 py-2"><i class="fa-solid fa-circle-check me-1"></i>Active</span>
                    @else
                        <span class="badge bg-secondary rounded-pill px-3 py-2"><i class="fa-solid fa-tower-broadcast me-1"></i>Awaiting Telco API Key</span>
                    @endif
                </div>
                <p class="text-secondary small mb-3">{{ $smsStatus['documentation'] }}</p>

                <div class="p-3 rounded-3 border border-secondary mb-3" style="background: rgba(15, 23, 42, 0.6);">
                    <div class="row g-2 small">
                        <div class="col-sm-4 text-secondary">Active Masking:</div>
                        <div class="col-sm-8 text-white fw-bold">{{ $smsStatus['masking'] }}</div>
                        <div class="col-sm-4 text-secondary">Supported Networks:</div>
                        <div class="col-sm-8 text-white">Jazz Mobilink, Telenor Pakistan, Twilio</div>
                    </div>
                </div>

                <div class="small text-muted">
                    <span class="text-info">Environment Keys:</span>
                    @foreach($smsStatus['required_env'] as $envKey)
                        <code class="text-secondary me-1">{{ $envKey }}</code>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

