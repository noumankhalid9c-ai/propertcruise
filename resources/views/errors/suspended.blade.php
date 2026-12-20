<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workspace Suspended — Property Cruise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #0f172a; color: #f8fafc; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .suspended-card { background: #1e293b; border-radius: 20px; border: 1px solid #dc2626; padding: 48px; max-width: 520px; text-align: center; box-shadow: 0 25px 50px -12px rgba(220, 38, 38, 0.2); }
    </style>
</head>
<body>
    <div class="suspended-card">
        <div class="text-warning fs-1 mb-3">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <h2 class="fw-extrabold mb-2">Agency Workspace Suspended</h2>
        <p class="text-secondary small mb-4">
            This real estate agency workspace has been temporarily suspended or deactivated by platform administration. All company CRM operations and listing updates are paused.
        </p>
        <div class="p-3 bg-dark bg-opacity-50 rounded-3 border border-secondary mb-4 text-start small">
            <div class="text-white-50 mb-1"><strong>Reason:</strong> Subscription expired or administrative review.</div>
            <div class="text-white-50"><strong>Resolution:</strong> Contact support at <a href="mailto:support@propertycruise.com" class="text-info text-decoration-none">support@propertycruise.com</a></div>
        </div>
        <div class="d-flex justify-content-center gap-3">
            <a href="/" class="btn btn-outline-light btn-sm rounded-pill px-4">Marketplace</a>
            <a href="/logout" class="btn btn-outline-danger btn-sm rounded-pill px-4">Sign Out</a>
        </div>
    </div>
</body>
</html>

