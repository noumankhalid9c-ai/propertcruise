<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Frequently Asked Questions — Property Cruise Lahore</title>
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
        .hero-faq {
            background: linear-gradient(135deg, #0f172a 0%, #0369a1 100%);
            color: white;
            padding: 70px 0;
        }
        .accordion-button:not(.collapsed) {
            background-color: #e0f2fe;
            color: #0284c7;
            font-weight: 700;
        }
        .accordion-button:focus {
            box-shadow: 0 0 0 0.25rem rgba(2, 132, 199, 0.25);
            border-color: #0284c7;
        }
        .accordion-item {
            border-radius: 12px !important;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            margin-bottom: 12px;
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
    <div class="hero-faq text-center">
        <div class="container">
            <span class="badge bg-white text-primary px-3 py-1 rounded-pill fw-bold mb-2">HELP CENTER & FAQ</span>
            <h1 class="display-5 fw-extrabold text-white mb-2">Frequently Asked Questions</h1>
            <p class="lead text-light opacity-75 max-w-xl mx-auto">
                Everything you need to know about Property Cruise marketplace, multi-tenant agency CRM, lead distribution, and Lahore property transactions.
            </p>
        </div>
    </div>

    <!-- MAIN FAQ ACCORDIONS -->
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-9">

                <!-- CATEGORY 1: For Agencies & Brokers -->
                <div class="mb-5">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="badge bg-primary text-white p-2 rounded-3"><i class="fa-solid fa-briefcase"></i></span>
                        <h4 class="fw-bold mb-0">For Real Estate Agencies & Brokers</h4>
                    </div>

                    <div class="accordion" id="faqAgencies">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#agency1">
                                    How does the multi-tenant architecture ensure my agency data remains private?
                                </button>
                            </h2>
                            <div id="agency1" class="accordion-collapse collapse show" data-bs-parent="#faqAgencies">
                                <div class="accordion-body text-muted">
                                    Property Cruise enforces single-database scoped multi-tenancy at the ORM layer (via <code>TenantScope</code> and <code>TenantContext</code>). Your leads, client contacts, private inventory, commissions, and staff payroll are strictly segregated by your unique <code>company_id</code>. Competitor agencies on the platform cannot access, view, or query your proprietary records.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#agency2">
                                    What are the 13 CRM pipeline stages included in the agency workspace?
                                </button>
                            </h2>
                            <div id="agency2" class="accordion-collapse collapse" data-bs-parent="#faqAgencies">
                                <div class="accordion-body text-muted">
                                    Our visual Kanban pipeline covers the complete Pakistani real estate transaction cycle:
                                    <ol class="mt-2 mb-0 small">
                                        <li><strong>New Inquiry:</strong> Fresh inbound lead from portal or manual entry.</li>
                                        <li><strong>Contacted:</strong> Agent made initial phone / WhatsApp contact.</li>
                                        <li><strong>Qualified:</strong> Verified budget, timeline, and location preference.</li>
                                        <li><strong>Site Visit Scheduled:</strong> Date & time fixed to show property in Lahore.</li>
                                        <li><strong>Site Visit Completed:</strong> Buyer inspected property in person.</li>
                                        <li><strong>Negotiation:</strong> Price offers and payment terms exchanging.</li>
                                        <li><strong>Offer Made:</strong> Written or verbal binding offer tabled.</li>
                                        <li><strong>Under Contract:</strong> Agreement draft initiated.</li>
                                        <li><strong>Token Deposited:</strong> Bayana / earnest deposit received.</li>
                                        <li><strong>Registry / NDC / Transfer:</strong> Society transfer paperwork initiated.</li>
                                        <li><strong>Deal Closed:</strong> Full payment exchanged and property handed over.</li>
                                        <li><strong>Commission Paid:</strong> Internal commission splits disbursed.</li>
                                        <li><strong>Lost:</strong> Inquiry disqualified or deal cancelled.</li>
                                    </ol>
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#agency3">
                                    How does the automatic 60/15/25 commission calculation work?
                                </button>
                            </h2>
                            <div id="agency3" class="accordion-collapse collapse" data-bs-parent="#faqAgencies">
                                <div class="accordion-body text-muted">
                                    When a deal reaches the "Deal Closed" stage, our commission engine calculates the gross commission (e.g., standard 1% or 2% of the property value) and automatically generates itemized payout records: <strong>60%</strong> to the closing agent, <strong>15%</strong> to the branch / team manager, and <strong>25%</strong> retained by the brokerage firm. Custom percentages can also be configured.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#agency4">
                                    What is the Lead Dispute & Quota Refund guarantee?
                                </button>
                            </h2>
                            <div id="agency4" class="accordion-collapse collapse" data-bs-parent="#faqAgencies">
                                <div class="accordion-body text-muted">
                                    If an automated lead delivered to your agency has an invalid/wrong phone number, is an out-of-budget time-waster, or a duplicate within 30 days, your agents can flag the lead for dispute within 48 hours. Upon Super Admin review, your monthly package lead quota is automatically restored with +1 credit.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CATEGORY 2: For Buyers & Investors -->
                <div class="mb-5">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="badge bg-success text-white p-2 rounded-3"><i class="fa-solid fa-house"></i></span>
                        <h4 class="fw-bold mb-0">For Property Buyers & Investors</h4>
                    </div>

                    <div class="accordion" id="faqBuyers">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#buyer1">
                                    What does the green "Verified Listing" badge mean?
                                </button>
                            </h2>
                            <div id="buyer1" class="accordion-collapse collapse show" data-bs-parent="#faqBuyers">
                                <div class="accordion-body text-muted">
                                    A Verified badge indicates that our compliance team has verified the property's physical location, authenticity of ownership or sole mandate, title or allotment documents, and recent photographs. This protects buyers from phantom listings and bait pricing.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#buyer2">
                                    How are land units (Marla and Kanal) calculated in Lahore?
                                </button>
                            </h2>
                            <div id="buyer2" class="accordion-collapse collapse" data-bs-parent="#faqBuyers">
                                <div class="accordion-body text-muted">
                                    In Lahore (including DHA and Bahria Town), <strong>1 Marla is standardized at 225 square feet</strong>. 1 Kanal equals 20 Marla, or 4,500 square feet. Our search engine normalizes all plot sizes to square feet behind the scenes so your search filters match accurately whether specified in Marla, Kanal, or Sq Ft.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#buyer3">
                                    Can I connect directly with the listing agent on WhatsApp?
                                </button>
                            </h2>
                            <div id="buyer3" class="accordion-collapse collapse" data-bs-parent="#faqBuyers">
                                <div class="accordion-body text-muted">
                                    Yes! Every listing detail page features a direct "WhatsApp Agent" button pre-filled with the property reference code, title, and asking price so you can start an immediate direct chat with the assigned certified broker.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CATEGORY 3: Subscriptions & Tech -->
                <div>
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="badge bg-info text-white p-2 rounded-3"><i class="fa-solid fa-server"></i></span>
                        <h4 class="fw-bold mb-0">Platform, API & Subscriptions</h4>
                    </div>

                    <div class="accordion" id="faqTech">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#tech1">
                                    Is there a free trial for real estate agencies?
                                </button>
                            </h2>
                            <div id="tech1" class="accordion-collapse collapse" data-bs-parent="#faqTech">
                                <div class="accordion-body text-muted">
                                    Yes! Every new agency workspace comes with a <strong>14-day free trial</strong> with full access to the CRM, staff management, and inventory syndication. No upfront credit card is required.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#tech2">
                                    Can we integrate Property Cruise with our custom website or external CRM?
                                </button>
                            </h2>
                            <div id="tech2" class="accordion-collapse collapse" data-bs-parent="#faqTech">
                                <div class="accordion-body text-muted">
                                    Yes. Property Cruise provides RESTful API endpoints (<code>/api/v1/properties</code>, <code>/api/v1/leads</code>, etc.) secured by Laravel Sanctum personal access tokens, allowing real-time synchronization with custom portals, mobile apps, or external ERP systems.
                                </div>
                            </div>
                        </div>
                    </div>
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
                <a href="/contact" class="text-white-50 text-decoration-none">Contact</a>
            </div>
        </div>
    </footer>

</body>
</html>

