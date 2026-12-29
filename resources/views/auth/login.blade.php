<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Platform & Agency Login — Property Cruise Lahore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0284c7;
            --primary-dark: #0369a1;
            --dark: #0f172a;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0369a1 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #1e293b;
            padding: 20px;
        }
        .login-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
            overflow: hidden;
            max-width: 460px;
            width: 100%;
        }
        .login-header {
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
        .form-control:focus {
            border-color: #0284c7;
            box-shadow: 0 0 0 4px rgba(2, 132, 199, 0.15);
        }
        .demo-chip {
            cursor: pointer;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            padding: 10px 14px;
            transition: all 0.2s;
            background: #f8fafc;
        }
        .demo-chip:hover {
            border-color: #0284c7;
            background: #e0f2fe;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <!-- HEADER -->
        <div class="login-header">
            <a href="/" class="text-white text-decoration-none fs-4 fw-extrabold d-block mb-1">
                <i class="fa-solid fa-compass text-info me-2"></i>PROPERTY <span class="text-info">CRUISE</span>
            </a>
            <p class="text-white-50 small mb-0">Super Admin & Real Estate Agency Portal Login</p>
        </div>

        <!-- FORM BODY -->
        <div class="p-4 p-md-5">
            @if(session('error'))
                <div class="alert alert-danger p-3 mb-4 rounded-3 small" role="alert">
                    <i class="fa-solid fa-circle-exclamation me-2"></i>{{ session('error') }}
                </div>
            @endif

            @if(session('success'))
                <div class="alert alert-success p-3 mb-4 rounded-3 small" role="alert">
                    <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
                </div>
            @endif

            <form action="/login" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fa-regular fa-envelope text-muted"></i></span>
                        <input type="email" name="email" id="emailInput" class="form-control border-start-0" placeholder="name@propertcruise.com" value="{{ old('email', 'admin@propertcruise.com') }}" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-bold text-muted mb-0">Password</label>
                        <a href="/forgot-password" class="small text-primary text-decoration-none">Forgot password?</a>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-lock text-muted"></i></span>
                        <input type="password" name="password" id="passwordInput" class="form-control border-start-0" placeholder="Enter password" value="Admin@12345" required>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="rememberMe" checked>
                        <label class="form-check-label small text-muted" for="rememberMe">Remember me</label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-3 fs-6 shadow-sm mb-4">
                    <i class="fa-solid fa-right-to-bracket me-2"></i> Sign In to Workspace
                </button>

                <!-- DEMO CREDENTIAL QUICK FILL -->
                <div class="border-top pt-3 mb-3">
                    <span class="text-muted fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px; text-transform: uppercase;">
                        Quick Auto-Fill Demo Credentials:
                    </span>
                    <div class="d-flex flex-column gap-2 mt-2">
                        <div class="demo-chip d-flex justify-content-between align-items-center" onclick="fillCreds('admin@propertcruise.com', 'Admin@12345')">
                            <div>
                                <span class="badge bg-danger px-2 py-1 small me-1">Super Admin</span>
                                <span class="small fw-semibold text-dark">admin@propertcruise.com</span>
                            </div>
                            <span class="text-primary small fw-bold">Use <i class="fa-solid fa-arrow-right"></i></span>
                        </div>
                        <div class="demo-chip d-flex justify-content-between align-items-center" onclick="fillCreds('tariq@apexproperties.pk', 'Apex@12345')">
                            <div>
                                <span class="badge bg-primary px-2 py-1 small me-1">Agency Owner</span>
                                <span class="small fw-semibold text-dark">tariq@apexproperties.pk</span>
                            </div>
                            <span class="text-primary small fw-bold">Use <i class="fa-solid fa-arrow-right"></i></span>
                        </div>
                    </div>
                </div>

                <div class="text-center pt-2 border-top">
                    <span class="small text-muted">Don't have an agency portal yet?</span><br>
                    <a href="/register-agency" class="small fw-bold text-primary text-decoration-none">
                        Onboard Your Agency with a 14-Day Free Trial
                    </a>
                </div>
            </form>
        </div>

        <!-- FOOTER -->
        <div class="bg-light p-3 text-center border-top">
            <a href="/" class="small text-muted text-decoration-none">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Public Marketplace
            </a>
        </div>
    </div>

    <script>
        function fillCreds(email, password) {
            document.getElementById('emailInput').value = email;
            document.getElementById('passwordInput').value = password;
        }
    </script>
</body>
</html>

