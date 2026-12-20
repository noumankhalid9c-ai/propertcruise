<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us — Property Cruise Lahore Office</title>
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
            background-color: #f8fafc;
            color: #1e293b;
        }
        .hero-contact {
            background: linear-gradient(135deg, #0f172a 0%, #0369a1 100%);
            color: white;
            padding: 70px 0;
        }
        .contact-card {
            background: white;
            border-radius: 16px;
            padding: 32px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
        }
        .info-box {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 24px;
        }
        .info-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: #e0f2fe;
            color: #0284c7;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom py-3 sticky-top">
        <div class="container">
            <a class="navbar-brand fw-extrabold fs-4 text-dark" href="/">
                <i class="fa-solid fa-compass text-primary me-2"></i>PROPERTY <span class="text-primary">CRUISE</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="/properties" class="btn btn-outline-secondary btn-sm fw-semibold rounded-pill px-3">Marketplace</a>
                <a href="/packages" class="btn btn-outline-primary btn-sm fw-semibold rounded-pill px-3">Packages</a>
                <a href="/register-agency" class="btn btn-primary btn-sm fw-semibold rounded-pill px-3">Join as Agency</a>
            </div>
        </div>
    </nav>

    <!-- HERO -->
    <div class="hero-contact text-center">
        <div class="container">
            <span class="badge bg-white text-primary px-3 py-1 rounded-pill fw-bold mb-2">GET IN TOUCH</span>
            <h1 class="display-5 fw-extrabold text-white mb-2">We're Here to Assist You</h1>
            <p class="lead text-light opacity-75 max-w-xl mx-auto">
                Have questions about onboarding your real estate agency, listing verification, or custom enterprise solutions? Contact our Lahore team.
            </p>
        </div>
    </div>

    <!-- MAIN SECTION -->
    <div class="container py-5">
        <div class="row g-5">
            <!-- Left: Office & Contact Info -->
            <div class="col-lg-5">
                <div class="pe-lg-4">
                    <span class="text-primary fw-bold text-uppercase small">Headquarters</span>
                    <h3 class="fw-extrabold text-dark mb-4">Lahore Operations Center</h3>

                    <div class="info-box">
                        <div class="info-icon"><i class="fa-solid fa-location-dot"></i></div>
                        <div>
                            <h6 class="fw-bold mb-1">Office Address</h6>
                            <p class="text-muted small mb-0">Plaza 42-C, Commercial Broadway, DHA Phase 5, Lahore, Punjab, Pakistan</p>
                        </div>
                    </div>

                    <div class="info-box">
                        <div class="info-icon"><i class="fa-solid fa-phone"></i></div>
                        <div>
                            <h6 class="fw-bold mb-1">Phone & UAN</h6>
                            <p class="text-muted small mb-0">+92 (42) 3571-0099 / +92 (300) 123-4567</p>
                        </div>
                    </div>

                    <div class="info-box">
                        <div class="info-icon"><i class="fa-brands fa-whatsapp"></i></div>
                        <div>
                            <h6 class="fw-bold mb-1">WhatsApp Direct Support</h6>
                            <p class="text-muted small mb-0">+92 300 1234567 (Mon - Sat, 9 AM to 7 PM PKT)</p>
                        </div>
                    </div>

                    <div class="info-box">
                        <div class="info-icon"><i class="fa-solid fa-envelope"></i></div>
                        <div>
                            <h6 class="fw-bold mb-1">Email Inquiries</h6>
                            <p class="text-muted small mb-0">
                                Agencies: <a href="mailto:partnerships@propertycruise.com" class="text-primary text-decoration-none">partnerships@propertycruise.com</a><br>
                                General Support: <a href="mailto:support@propertycruise.com" class="text-primary text-decoration-none">support@propertycruise.com</a>
                            </p>
                        </div>
                    </div>

                    <div class="p-3 bg-light rounded-3 border mt-4">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <i class="fa-solid fa-clock text-primary"></i>
                            <strong class="small">Office Hours</strong>
                        </div>
                        <p class="small text-muted mb-0">Monday – Saturday: 09:30 AM – 06:30 PM PKT<br>Sunday: Emergency Lead Support via WhatsApp</p>
                    </div>
                </div>
            </div>

            <!-- Right: Interactive Form -->
            <div class="col-lg-7">
                <div class="contact-card">
                    <h4 class="fw-bold text-dark mb-1">Send Us a Message</h4>
                    <p class="text-muted small mb-4">Fill out the form below and an account manager will respond within 4 business hours.</p>

                    <form onsubmit="event.preventDefault(); document.getElementById('contactSentAlert').classList.remove('d-none'); this.reset();">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" placeholder="Mian Tariq" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Phone / WhatsApp <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" placeholder="+92 300 0000000" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Email Address <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" placeholder="name@domain.pk" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Inquiry Category</label>
                                <select class="form-select">
                                    <option>Agency Onboarding & SaaS</option>
                                    <option>Property Listing Verification</option>
                                    <option>Developer / Society Partnerships</option>
                                    <option>Billing & Subscription</option>
                                    <option>General Feedback</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold text-muted">Message / Requirements <span class="text-danger">*</span></label>
                                <textarea class="form-control" rows="5" placeholder="Tell us how we can help your brokerage or real estate transactions..." required></textarea>
                            </div>
                            <div class="col-12">
                                <div id="contactSentAlert" class="alert alert-success d-none mb-3 py-2 small">
                                    <i class="fa-solid fa-circle-check me-1"></i> Thank you! Your message has been received. Our Lahore team will reach out to you shortly.
                                </div>
                                <button type="submit" class="btn btn-primary px-4 py-2 fw-bold rounded-3">
                                    <i class="fa-regular fa-paper-plane me-2"></i> Submit Inquiry
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="bg-dark text-white-50 py-4 border-top border-secondary text-center small">
        <div class="container">
            <p class="mb-1">© {{ date('Y') }} Property Cruise Pakistan. Engineered for Lahore Real Estate.</p>
            <div class="d-flex justify-content-center gap-3">
                <a href="/" class="text-white-50 text-decoration-none">Home</a>
                <a href="/properties" class="text-white-50 text-decoration-none">Properties</a>
                <a href="/packages" class="text-white-50 text-decoration-none">Packages</a>
                <a href="/terms" class="text-white-50 text-decoration-none">Terms</a>
                <a href="/faq" class="text-white-50 text-decoration-none">FAQs</a>
            </div>
        </div>
    </footer>

</body>
</html>

