<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — Access Denied | Property Cruise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #0f172a; color: #f8fafc; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .error-card { background: #1e293b; border-radius: 20px; border: 1px solid #334155; padding: 48px; max-width: 520px; text-align: center; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5); }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="text-danger fs-1 mb-3">
            <i class="fa-solid fa-ban"></i>
        </div>
        <h2 class="fw-extrabold mb-2">403 — Access Denied</h2>
        <p class="text-secondary small mb-4">
            {{ $exception->getMessage() ?: 'You do not have permission to view or manage this agency workspace. Cross-tenant access is strictly forbidden by Property Cruise security protocols.' }}
        </p>
        <div class="d-flex justify-content-center gap-3">
            <a href="/" class="btn btn-outline-light btn-sm rounded-pill px-4">Marketplace</a>
            <a href="/login" class="btn btn-primary btn-sm rounded-pill px-4">Back to Login</a>
        </div>
    </div>
</body>
</html>

