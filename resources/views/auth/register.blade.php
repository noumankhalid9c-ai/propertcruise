<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account — Property Cruise Lahore</title>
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
        .register-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
            max-width: 500px;
            width: 100%;
            overflow: hidden;
        }
        .register-header {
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
    <div class="register-card">
        <div class="register-header">
            <a href="/" class="text-white text-decoration-none fs-4 fw-extrabold d-block mb-1">
                <i class="fa-solid fa-compass text-info me-2"></i>PROPERTY <span class="text-info">CRUISE</span>
            </a>
            <p class="text-white-50 small mb-0">Public Client & Investor Registration</p>
        </div>

        <div class="p-4 p-md-5">
            @if ($errors->any())
                <div class="alert alert-danger p-3 mb-4 rounded-3 small">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="/register" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">Full Name</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="e.g. Ahmad Khan" required autofocus>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">Email Address</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="name@domain.com" required>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">Phone Number / WhatsApp</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="0300-1234567">
                </div>

                <div class="row g-2 mb-4">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-muted">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Min 8 characters" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-muted">Confirm Password</label>
                        <input type="password" name="password_confirmation" class="form-control" placeholder="Repeat password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-3 shadow-sm mb-3">
                    <i class="fa-solid fa-user-plus me-2"></i> Create Account
                </button>

                <div class="text-center pt-2">
                    <span class="small text-muted">Already have an account?</span>
                    <a href="/login" class="small fw-bold text-primary text-decoration-none ms-1">Sign In</a>
                </div>
            </form>
        </div>

        <div class="bg-light p-3 text-center border-top">
            <span class="small text-muted">Looking to onboard your brokerage? </span>
            <a href="/register-agency" class="small fw-bold text-primary text-decoration-none">Register Real Estate Agency</a>
        </div>
    </div>
</body>
</html>

