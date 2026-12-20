<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — Property Cruise Lahore</title>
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
        .auth-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
            max-width: 460px;
            width: 100%;
            overflow: hidden;
        }
        .auth-header {
            background: #0f172a;
            color: #ffffff;
            padding: 32px 32px 24px;
            text-align: center;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px 16px;
            border: 1px solid #cbd5e1;
        }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="auth-header">
            <a href="/" class="text-white text-decoration-none fs-4 fw-extrabold d-block mb-1">
                <i class="fa-solid fa-compass text-info me-2"></i>PROPERTY <span class="text-info">CRUISE</span>
            </a>
            <p class="text-white-50 small mb-0">Reset Your Account Password</p>
        </div>

        <div class="p-4 p-md-5">
            @if(session('success'))
                <div class="alert alert-success p-3 mb-4 rounded-3 small">
                    <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
                    @if(session('reset_url'))
                        <div class="mt-2 pt-2 border-top">
                            <span class="d-block text-muted small fw-bold">Demo Direct Reset Link:</span>
                            <a href="{{ session('reset_url') }}" class="btn btn-sm btn-dark mt-1 text-wrap text-break" style="font-size: 0.75rem;">
                                Click here to open password reset screen <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    @endif
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger p-3 mb-4 rounded-3 small">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <p class="text-muted small mb-4">
                Enter your verified email address below and we'll generate a secure token to reset your password.
            </p>

            <form action="/forgot-password" method="POST">
                @csrf

                <div class="mb-4">
                    <label class="form-label small fw-bold text-muted">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="name@domain.com" value="{{ old('email') }}" required autofocus>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-3 shadow-sm mb-3">
                    <i class="fa-solid fa-paper-plane me-2"></i> Send Password Reset Link
                </button>

                <div class="text-center pt-2">
                    <a href="/login" class="small fw-bold text-primary text-decoration-none">
                        <i class="fa-solid fa-arrow-left me-1"></i> Back to Login
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

