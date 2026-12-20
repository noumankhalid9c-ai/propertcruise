<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Email Address — Property Cruise Lahore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0369a1 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .verify-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
            max-width: 480px;
            width: 100%;
            overflow: hidden;
            text-align: center;
        }
        .verify-header {
            background: #0f172a;
            color: #ffffff;
            padding: 32px 32px 24px;
        }
    </style>
</head>
<body>
    <div class="verify-card">
        <div class="verify-header">
            <a href="/" class="text-white text-decoration-none fs-4 fw-extrabold d-block mb-1">
                <i class="fa-solid fa-compass text-info me-2"></i>PROPERTY <span class="text-info">CRUISE</span>
            </a>
            <p class="text-white-50 small mb-0">Email Verification Required</p>
        </div>

        <div class="p-4 p-md-5">
            <div class="mb-4">
                <div class="rounded-circle bg-warning bg-opacity-10 d-inline-flex p-3 text-warning mb-3">
                    <i class="fa-solid fa-envelope-circle-check fs-1"></i>
                </div>
                <h5 class="fw-bold text-dark">Verify Your Email Address</h5>
                <p class="text-muted small">
                    Thanks for joining Property Cruise! Before continuing, please check your inbox for the verification link we sent to <strong>{{ auth()->user()->email ?? 'your email' }}</strong>.
                </p>
            </div>

            @if (session('success'))
                <div class="alert alert-success p-3 mb-4 rounded-3 small">
                    <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
                    @if(session('verification_url'))
                        <div class="mt-2 pt-2 border-top">
                            <span class="d-block text-muted small fw-bold">Demo Verification Link:</span>
                            <a href="{{ session('verification_url') }}" class="btn btn-sm btn-dark mt-1 text-wrap text-break" style="font-size: 0.75rem;">
                                Verify Email Now <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    @endif
                </div>
            @endif

            <form action="{{ route('verification.send') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-3 shadow-sm mb-3">
                    <i class="fa-solid fa-arrow-rotate-right me-2"></i> Resend Verification Email
                </button>
            </form>

            <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                <a href="/profile" class="small text-muted text-decoration-none">Edit Profile</a>
                <a href="/logout" class="small text-danger fw-bold text-decoration-none">
                    <i class="fa-solid fa-right-from-bracket me-1"></i> Log Out
                </a>
            </div>
        </div>
    </div>
</body>
</html>

