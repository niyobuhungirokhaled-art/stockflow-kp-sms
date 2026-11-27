@extends('layouts.landing')

@section('title', 'Platform Features — StockFlowKP')

@section('styles')
    <style>
        :root {
            --primary: #1557f6;
            --primary-dark: #0e3dcc;
            --navy: #07133f;
            --muted: #667085;
            --line: #e4e9f2;
            --soft-blue: #eef5ff;
            --orange: #ff7a00;
            --emerald: #10b981;
        }

        /* Base Section Layout */
        .features-hero-section {
            padding: 90px 0 60px;
            background: radial-gradient(circle at 10% 20%, rgba(21, 87, 246, 0.05), transparent 45%),
                        radial-gradient(circle at 90% 80%, rgba(255, 122, 0, 0.04), transparent 45%),
                        #f8fafc;
            position: relative;
            overflow: hidden;
            text-align: center;
        }

        .container-custom {
            width: min(100% - 96px, 1140px);
            margin-inline: auto;
            position: relative;
            z-index: 2;
        }

        .features-tag {
            background: var(--soft-blue);
            color: var(--primary);
            font-size: 0.8rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            padding: 6px 16px;
            border-radius: 99px;
            display: inline-block;
            margin-bottom: 20px;
            border: 1px solid rgba(21, 87, 246, 0.15);
            box-shadow: 0 2px 10px rgba(21, 87, 246, 0.08);
        }

        .features-hero-title {
            color: var(--navy);
            font-size: clamp(2.2rem, 4.5vw, 3.5rem);
            font-weight: 850;
            letter-spacing: -.03em;
            line-height: 1.15;
            margin-bottom: 20px;
            max-width: 880px;
            margin-inline: auto;
        }

        .features-hero-subtitle {
            color: var(--muted);
            font-size: 1.15rem;
            line-height: 1.6;
            font-weight: 500;
            max-width: 720px;
            margin-inline: auto;
        }

        /* Detail Blocks styling */
        .feature-block-section {
            padding: 90px 0;
            background: #fff;
            border-bottom: 1px solid var(--line);
        }

        .feature-block-section:nth-child(even) {
            background: #f8fafc;
        }

        .feature-block-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: center;
        }

        .feature-block-section:nth-child(even) .feature-block-grid .feature-visual-wrap {
            order: -1;
        }

        .feature-content h2 {
            font-size: 2.2rem;
            font-weight: 850;
            color: var(--navy);
            letter-spacing: -0.02em;
            margin-bottom: 20px;
        }

        .feature-content p {
            color: #475569;
            font-size: 1.05rem;
            line-height: 1.7;
            margin-bottom: 25px;
        }

        .feature-list-check {
            list-style: none;
            padding: 0;
            margin: 0 0 30px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .feature-list-check li {
            font-size: 0.98rem;
            font-weight: 600;
            color: var(--navy);
            display: flex;
            align-items: flex-start;
            gap: 12px;
            line-height: 1.5;
        }

        .feature-list-check li i {
            color: #10b981;
            font-size: 1.3rem;
            margin-top: 1px;
            flex-shrink: 0;
        }

        .feature-visual-wrap {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 24px;
            padding: 0;
            box-shadow: 0 20px 40px rgba(7, 19, 63, 0.08);
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .feature-visual-wrap:hover {
            transform: translateY(-4px);
            box-shadow: 0 24px 48px rgba(7, 19, 63, 0.12);
        }

        .feature-visual-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .feature-badge-floating {
            position: absolute;
            bottom: 20px;
            left: 20px;
            right: 20px;
            background: rgba(7, 19, 63, 0.85);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #fff;
            padding: 14px 20px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }

        /* Pure CSS/SVG Mockups styling */
        .mockup-svg {
            width: 100%;
            height: auto;
            max-width: 380px;
        }

        /* Global Call to Action Section */
        .cta-section {
            padding: 90px 0;
            background: radial-gradient(circle at 10% 20%, rgba(21, 87, 246, 0.02), transparent 45%), #f8fafc;
        }

        .cta-card {
            background: linear-gradient(135deg, var(--navy), #0a1b5c);
            border-radius: 28px;
            padding: 60px 40px;
            text-align: center;
            color: #fff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(7, 19, 63, 0.15);
        }

        .cta-title {
            font-size: 2.4rem;
            font-weight: 850;
            letter-spacing: -0.03em;
            margin-bottom: 15px;
        }

        .cta-desc {
            font-size: 1.1rem;
            color: rgba(255, 255, 255, 0.8);
            max-width: 600px;
            margin: 0 auto 30px;
            font-weight: 400;
        }

        .cta-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        /* Responsive Breakpoints */
        @media (max-width: 991px) {
            .feature-block-grid {
                grid-template-columns: 1fr;
                gap: 40px;
            }
            .feature-block-section:nth-child(even) .feature-block-grid .feature-visual-wrap {
                order: 0;
            }
            .container-custom {
                width: min(100% - 48px, 100%);
            }
        }

        @media (max-width: 767px) {
            .features-hero-section {
                padding: 60px 0 40px;
            }
            .feature-block-section {
                padding: 50px 0;
            }
            .cta-card {
                padding: 40px 24px;
            }
        }
    </style>
@endsection

@section('content')
    <!-- Hero Header -->
    <header class="features-hero-section">
        <div class="container-custom">
            <span class="features-tag"><i class="bi bi-layers-half me-1"></i> Unified Operating System</span>
            <h1 class="features-hero-title">Everything You Need to Run & Scale Your Business</h1>
            <p class="features-hero-subtitle">
                A powerful multi-tenant suite with tailormade modules for Hotels & Resorts, POS Retail Counters, Kitchen Costing, and Multi-Branch Networks in East Africa.
            </p>
        </div>
    </header>

    <!-- Hotel & Resort Management Section (Featured First) -->
    <section class="feature-block-section" style="background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);">
        <div class="container-custom">
            <div class="feature-block-grid">
                <div class="feature-content">
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-20 px-3 py-1.5 rounded-pill mb-3 fw-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: 1px;">
                        <i class="bi bi-building me-1"></i> Premium Hospitality Suite
                    </span>
                    <h2>Hotel, Resort & Minibar Operations</h2>
                    <p>
                        Transform guest experiences and automate back-of-house hotel workflows. From instant Front Desk check-ins to Minibar room stock tracking, Housekeeping workstations, and FIFO kitchen production costing — everything syncs in real-time.
                    </p>
                    <ul class="feature-list-check">
                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            <div>
                                <strong>Front Desk & Reservations:</strong> Seamless check-ins, guest folios, automated checkout statements, and bill splitting.
                            </div>
                        </li>
                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            <div>
                                <strong>Minibar & Room Refreshments:</strong> Track room stock par levels, perform daily consumption checks, and auto-charge Guest Folios.
                            </div>
                        </li>
                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            <div>
                                <strong>Housekeeping & Maintenance Workstation:</strong> Live room readiness statuses (Dirty, In-Progress, Clean & Ready) with automated staff assignment.
                            </div>
                        </li>
                        <li>
                            <i class="bi bi-check-circle-fill"></i>
                            <div>
                                <strong>Kitchen Production & Recipe Costing:</strong> Batch production FIFO cost flows, raw material stock movements, and food order sync.
                            </div>
                        </li>
                    </ul>
                    <a href="{{ route('register') }}" class="btn btn-brand btn-lg rounded-pill px-4 shadow-sm">
                        <i class="bi bi-building me-2"></i> Launch Hotel Management
                    </a>
                </div>
                <div class="feature-visual-wrap" style="aspect-ratio: 4/3;">
                    <img src="{{ asset('assets/images/hotel_management_system.png') }}" alt="Hotel Management System Front Desk & Minibar" style="width: 100%; height: 100%; object-fit: cover;">
                    <div class="feature-badge-floating">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                                <i class="bi bi-check-all fs-4"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-white" style="font-size: 0.95rem;">Hotel Suite Active</h6>
                                <small style="color: rgba(255,255,255,0.7); font-size: 0.78rem;">Front Desk • Minibar • Housekeeping • Kitchen</small>
                            </div>
                        </div>
                        <span class="badge bg-success text-white fw-bold px-3 py-1.5 rounded-pill" style="font-size: 0.75rem;">LIVE READY</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- POS Section -->
    <section class="feature-block-section">
        <div class="container-custom">
            <div class="feature-block-grid">
                <div class="feature-content">
                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-20 px-3 py-1.5 rounded-pill mb-3 fw-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: 1px;">
                        <i class="bi bi-cart-check me-1"></i> Retail & Counter Billing
                    </span>
                    <h2>Lightning-Fast POS & Billing</h2>
                    <p>
                        Speed up checkout times and reduce counter queues. StockFlowKP’s modern POS interface is optimized for rapid barcode scans, quick keyboard commands, and instant digital receipt creation.
                    </p>
                    <ul class="feature-list-check">
                        <li><i class="bi bi-check-circle-fill"></i> Barcode and QR-code scanner integrations</li>
                        <li><i class="bi bi-check-circle-fill"></i> Offline checkout capabilities with automated sync</li>
                        <li><i class="bi bi-check-circle-fill"></i> Support for mobile money (M-Pesa, Tigo Pesa, Airtel Money) and cash payments</li>
                    </ul>
                    <a href="{{ route('register') }}" class="btn btn-brand rounded-pill px-4">Try POS Module</a>
                </div>
                <div class="feature-visual-wrap" style="aspect-ratio: 4/3;">
                    <img src="{{ asset('assets/images/african_pos_checkout.png') }}" alt="African POS Checkout" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
            </div>
        </div>
    </section>

    <!-- Inventory Section -->
    <section class="feature-block-section">
        <div class="container-custom">
            <div class="feature-block-grid">
                <div class="feature-content">
                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-20 px-3 py-1.5 rounded-pill mb-3 fw-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: 1px;">
                        <i class="bi bi-boxes me-1"></i> Stock Control & Tracking
                    </span>
                    <h2>Smart Inventory & Stock Control</h2>
                    <p>
                        Keep track of your products across all shelves and storage units. StockFlowKP monitors stock levels in real-time, giving you automated low-stock warnings and tracking periodic closing stock.
                    </p>
                    <ul class="feature-list-check">
                        <li><i class="bi bi-check-circle-fill"></i> Periodic stock movement reports</li>
                        <li><i class="bi bi-check-circle-fill"></i> Low stock notifications and email alerts</li>
                        <li><i class="bi bi-check-circle-fill"></i> Purchase payments and supplier logs</li>
                    </ul>
                    <a href="{{ route('register') }}" class="btn btn-brand rounded-pill px-4">Explore Inventory Tools</a>
                </div>
                <div class="feature-visual-wrap" style="padding: 30px;">
                    <svg class="mockup-svg" viewBox="0 0 400 300">
                        <rect x="0" y="0" width="400" height="300" fill="#f8fafc" rx="16"/>
                        <!-- Stock cards representation -->
                        <rect x="40" y="50" width="140" height="90" rx="14" fill="#ffffff" stroke="var(--line)" stroke-width="2"/>
                        <text x="55" y="78" font-family="'Inter', sans-serif" font-weight="800" font-size="20" fill="var(--primary)">1,480</text>
                        <text x="55" y="98" font-family="'Inter', sans-serif" font-weight="700" font-size="11" fill="var(--navy)">In-Stock Items</text>
                        <text x="55" y="116" font-family="'Inter', sans-serif" font-weight="500" font-size="9" fill="var(--muted)">Across all categories</text>

                        <rect x="200" y="50" width="160" height="90" rx="14" fill="#ffffff" stroke="var(--line)" stroke-width="2"/>
                        <rect x="215" y="68" width="8" height="8" rx="4" fill="var(--orange)"/>
                        <text x="230" y="76" font-family="'Inter', sans-serif" font-weight="800" font-size="12" fill="var(--navy)">LOW STOCK ALERT</text>
                        <text x="215" y="102" font-family="'Inter', sans-serif" font-weight="600" font-size="10" fill="var(--muted)">Cooking Oil (3L)</text>
                        <text x="345" y="102" font-family="'Inter', sans-serif" font-weight="700" font-size="10" fill="var(--orange)" text-anchor="end">4 left</text>

                        <!-- Stock Movement list representation -->
                        <rect x="40" y="160" width="320" height="90" rx="14" fill="#ffffff" stroke="var(--line)" stroke-width="2"/>
                        <text x="55" y="185" font-family="'Inter', sans-serif" font-weight="700" font-size="10" fill="var(--navy)">STOCK MOVEMENT LOG</text>
                        <line x1="55" y1="195" x2="345" y2="195" stroke="var(--line)" stroke-width="1"/>
                        <text x="55" y="214" font-family="'Inter', sans-serif" font-weight="600" font-size="9" fill="var(--navy)">Received shipment - Supplier A</text>
                        <text x="345" y="214" font-family="'Inter', sans-serif" font-weight="700" font-size="9" fill="#10b981" text-anchor="end">+150 units</text>
                        <text x="55" y="234" font-family="'Inter', sans-serif" font-weight="600" font-size="9" fill="var(--navy)">Sales reduction - Terminal 2</text>
                        <text x="345" y="234" font-family="'Inter', sans-serif" font-weight="700" font-size="9" fill="#ef4444" text-anchor="end">-12 units</text>
                    </svg>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="feature-block-section">
        <div class="container-custom">
            <div class="feature-block-grid">
                <div class="feature-content">
                    <span class="badge bg-secondary bg-opacity-10 text-dark border border-secondary border-opacity-20 px-3 py-1.5 rounded-pill mb-3 fw-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: 1px;">
                        <i class="bi bi-tools me-1"></i> Servicing & Repairs
                    </span>
                    <h2>Advanced Service Requests & Timeline</h2>
                    <p>
                        Not just for physical products. If you run a repair shop, custom laundry, or servicing center, StockFlowKP allows you to track customer service requests, log step-by-step progress timelines, and manage service payments.
                    </p>
                    <ul class="feature-list-check">
                        <li><i class="bi bi-check-circle-fill"></i> Custom service request details and pricing multipliers</li>
                        <li><i class="bi bi-check-circle-fill"></i> Live service progress timelines for customer tracking</li>
                        <li><i class="bi bi-check-circle-fill"></i> Branch-isolated assignments for engineers/technicians</li>
                    </ul>
                    <a href="{{ route('register') }}" class="btn btn-brand rounded-pill px-4">Try Service Module</a>
                </div>
                <div class="feature-visual-wrap" style="padding: 30px;">
                    <svg class="mockup-svg" viewBox="0 0 400 300">
                        <rect x="0" y="0" width="400" height="300" fill="#f8fafc" rx="16"/>
                        <!-- Service timeline mockup -->
                        <rect x="40" y="40" width="320" height="220" rx="14" fill="#ffffff" stroke="var(--line)" stroke-width="2"/>
                        <text x="55" y="68" font-family="'Inter', sans-serif" font-weight="800" font-size="12" fill="var(--navy)">SERVICE REQUEST #SR-908</text>
                        
                        <!-- Timeline dots and lines -->
                        <line x1="70" y1="100" x2="70" y2="210" stroke="var(--line)" stroke-width="3"/>
                        
                        <!-- Step 1 (Completed) -->
                        <circle cx="70" cy="100" r="8" fill="#10b981"/>
                        <circle cx="70" cy="100" r="4" fill="#ffffff"/>
                        <text x="90" y="103" font-family="'Inter', sans-serif" font-weight="700" font-size="10" fill="var(--navy)">Request Received</text>
                        <text x="90" y="117" font-family="'Inter', sans-serif" font-weight="500" font-size="9" fill="var(--muted)">July 15, 08:30 AM</text>
                        
                        <!-- Step 2 (Active) -->
                        <circle cx="70" cy="155" r="10" fill="rgba(21, 87, 246, 0.15)"/>
                        <circle cx="70" cy="155" r="5" fill="var(--primary)"/>
                        <text x="90" y="158" font-family="'Inter', sans-serif" font-weight="700" font-size="10" fill="var(--primary)">In Progress (Repairing)</text>
                        <text x="90" y="172" font-family="'Inter', sans-serif" font-weight="500" font-size="9" fill="var(--muted)">Assigned to Engineer Petson</text>
                        
                        <!-- Step 3 (Pending) -->
                        <circle cx="70" cy="210" r="8" fill="#e2e8f0"/>
                        <text x="90" y="213" font-family="'Inter', sans-serif" font-weight="700" font-size="10" fill="var(--muted)">Ready for Pickup</text>
                    </svg>
                </div>
            </div>
        </div>
    </section>

    <!-- Multi-Branch Isolation Section -->
    <section class="feature-block-section">
        <div class="container-custom">
            <div class="feature-block-grid">
                <div class="feature-content">
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-20 px-3 py-1.5 rounded-pill mb-3 fw-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: 1px;">
                        <i class="bi bi-diagram-3 me-1"></i> Multi-Location & Branch Security
                    </span>
                    <h2>Strict Multi-Branch Data Isolation</h2>
                    <p>
                        Keep your branches organized without data leakage. StockFlowKP ensures that sellers can only search, sell, and view products in their active branch, while you as the Super Admin have consolidated analytics.
                    </p>
                    <ul class="feature-list-check">
                        <li><i class="bi bi-check-circle-fill"></i> Branch-specific user scopes and session keys</li>
                        <li><i class="bi bi-check-circle-fill"></i> Unified headquarter inventory control panel</li>
                        <li><i class="bi bi-check-circle-fill"></i> Isolated daily revenue reports for separate tax filings</li>
                    </ul>
                    <a href="{{ route('register') }}" class="btn btn-brand rounded-pill px-4">Scale to Multi-Branch</a>
                </div>
                <div class="feature-visual-wrap" style="padding: 30px;">
                    <svg class="mockup-svg" viewBox="0 0 400 300">
                        <rect x="0" y="0" width="400" height="300" fill="#f8fafc" rx="16"/>
                        <!-- Branch boxes -->
                        <rect x="40" y="45" width="320" height="50" rx="10" fill="#ffffff" stroke="var(--line)" stroke-width="2"/>
                        <circle cx="65" cy="70" r="14" fill="var(--soft-blue)"/>
                        <text x="65" y="74" font-family="'Inter', sans-serif" font-weight="800" font-size="11" fill="var(--primary)" text-anchor="middle">HQ</text>
                        <text x="95" y="70" font-family="'Inter', sans-serif" font-weight="800" font-size="11" fill="var(--navy)">Headquarters (Dar es Salaam)</text>
                        <text x="95" y="84" font-family="'Inter', sans-serif" font-weight="500" font-size="9" fill="var(--muted)">Global Controller & Master Inventory</text>

                        <rect x="40" y="115" width="320" height="50" rx="10" fill="#ffffff" stroke="var(--line)" stroke-width="2"/>
                        <circle cx="65" cy="140" r="14" fill="rgba(16, 185, 129, 0.1)"/>
                        <text x="65" y="144" font-family="'Inter', sans-serif" font-weight="800" font-size="11" fill="#10b981" text-anchor="middle">B1</text>
                        <text x="95" y="140" font-family="'Inter', sans-serif" font-weight="800" font-size="11" fill="var(--navy)">Branch 1 (Mwanza Terminal)</text>
                        <text x="95" y="154" font-family="'Inter', sans-serif" font-weight="500" font-size="9" fill="var(--muted)">Seller session isolated - local inventory only</text>

                        <rect x="40" y="185" width="320" height="50" rx="10" fill="#ffffff" stroke="var(--line)" stroke-width="2"/>
                        <circle cx="65" cy="210" r="14" fill="rgba(255, 122, 0, 0.1)"/>
                        <text x="65" y="214" font-family="'Inter', sans-serif" font-weight="800" font-size="11" fill="var(--orange)" text-anchor="middle">B2</text>
                        <text x="95" y="210" font-family="'Inter', sans-serif" font-weight="800" font-size="11" fill="var(--navy)">Branch 2 (Arusha Outlet)</text>
                        <text x="95" y="224" font-family="'Inter', sans-serif" font-weight="500" font-size="9" fill="var(--muted)">Seller session isolated - local inventory only</text>
                    </svg>
                </div>
            </div>
        </div>
    </section>

    <!-- Global CTA -->
    <section class="cta-section">
        <div class="container-custom">
            <div class="cta-card">
                <h2 class="cta-title">Ready to Automate Your Operations?</h2>
                <p class="cta-desc">Get access to all modules including Hotel Management, Minibar, POS, Inventory, and Service tracking under a 7-day free trial.</p>
                <div class="cta-buttons">
                    <a href="{{ route('register') }}" class="btn btn-brand btn-lg rounded-pill px-5">Start Free Trial Now</a>
                    <a href="{{ route('contact') }}" class="btn-brand-outline" style="color: #fff; border-color: rgba(255,255,255,0.4); background: transparent;">Request Demo</a>
                </div>
            </div>
        </div>
    </section>
@endsection
