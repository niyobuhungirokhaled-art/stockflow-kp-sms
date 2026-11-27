@extends('layouts.landing')

@section('title', 'About Us — StockFlowKP')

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
        }

        /* Base Section Layout */
        .about-section {
            padding: 80px 0;
            background: radial-gradient(circle at 10% 20%, rgba(21, 87, 246, 0.02), transparent 45%),
                        radial-gradient(circle at 90% 80%, rgba(255, 122, 0, 0.02), transparent 45%),
                        #f8fafc;
            position: relative;
            overflow: hidden;
        }

        .container-custom {
            width: min(100% - 96px, 1140px);
            margin-inline: auto;
            position: relative;
            z-index: 2;
        }

        /* Decorative Background elements */
        .about-section::before {
            content: "";
            position: absolute;
            top: 10%;
            left: 2%;
            width: 80px;
            height: 100px;
            background-image: radial-gradient(var(--line) 1.5px, transparent 1.5px);
            background-size: 14px 14px;
            opacity: 0.6;
            pointer-events: none;
        }

        /* Hero Text Styles */
        .about-hero {
            text-align: center;
            max-width: 800px;
            margin: 0 auto 70px;
        }

        .about-tag {
            background: var(--soft-blue);
            color: var(--primary);
            font-size: 0.8rem;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            padding: 6px 16px;
            border-radius: 99px;
            display: inline-block;
            margin-bottom: 20px;
            border: 1px solid rgba(21, 87, 246, 0.1);
        }

        .about-title {
            color: var(--navy);
            font-size: clamp(2.2rem, 4.5vw, 3.5rem);
            font-weight: 800;
            letter-spacing: -.03em;
            line-height: 1.15;
            margin-bottom: 20px;
        }

        .about-subtitle {
            color: var(--muted);
            font-size: 1.15rem;
            line-height: 1.6;
            font-weight: 500;
        }

        /* Story Grid */
        .story-grid {
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 60px;
            align-items: center;
            margin-bottom: 90px;
        }

        .story-text h2 {
            font-size: 2.1rem;
            font-weight: 800;
            color: var(--navy);
            letter-spacing: -0.02em;
            margin-bottom: 20px;
            position: relative;
        }
        
        .story-text h2::after {
            content: "";
            display: block;
            width: 50px;
            height: 3px;
            background: var(--primary);
            margin-top: 12px;
            border-radius: 99px;
        }

        .story-text p {
            color: #475569;
            font-size: 1.05rem;
            line-height: 1.7;
            margin-bottom: 20px;
        }

        /* High fidelity Visual illustration */
        .story-visual {
            position: relative;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 24px;
            padding: 30px;
            box-shadow: 0 20px 40px rgba(7, 19, 63, 0.03);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            margin-bottom: 90px;
        }

        .stat-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 20px;
            padding: 35px 24px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(7, 19, 63, 0.02);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(7, 19, 63, 0.05);
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: -0.03em;
            margin-bottom: 8px;
            line-height: 1;
        }

        .stat-number span {
            color: var(--orange);
        }

        .stat-label {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 6px;
        }

        .stat-desc {
            font-size: 0.9rem;
            color: var(--muted);
            margin-bottom: 0;
        }

        /* Core Values Section */
        .values-section {
            margin-bottom: 90px;
        }

        .section-header-centered {
            text-align: center;
            max-width: 600px;
            margin: 0 auto 50px;
        }

        .section-header-centered h2 {
            font-size: 2.1rem;
            font-weight: 800;
            color: var(--navy);
            letter-spacing: -0.02em;
            margin-bottom: 12px;
        }

        .section-header-centered p {
            color: var(--muted);
            font-size: 1rem;
        }

        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 24px;
        }

        .value-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 20px;
            padding: 30px;
            transition: all 0.3s ease;
            position: relative;
        }

        .value-card:hover {
            transform: translateY(-5px);
            border-color: rgba(21, 87, 246, 0.3);
            box-shadow: 0 15px 35px rgba(21, 87, 246, 0.05);
        }

        .value-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: var(--soft-blue);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .value-card:hover .value-icon {
            background: var(--primary);
            color: #fff;
            transform: scale(1.05);
        }

        .value-title {
            font-size: 1.15rem;
            font-weight: 750;
            color: var(--navy);
            margin-bottom: 10px;
        }

        .value-desc {
            font-size: 0.92rem;
            color: var(--muted);
            line-height: 1.5;
            margin-bottom: 0;
        }

        /* CTA Card */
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

        .cta-card::before {
            content: "";
            position: absolute;
            top: -50%;
            left: -30%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(21, 87, 246, 0.15), transparent 60%);
            pointer-events: none;
        }

        .cta-card::after {
            content: "";
            position: absolute;
            bottom: -50%;
            right: -30%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255, 122, 0, 0.1), transparent 60%);
            pointer-events: none;
        }

        .cta-title {
            font-size: 2.2rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            margin-bottom: 15px;
        }

        .cta-desc {
            font-size: 1.1rem;
            color: rgba(255, 255, 255, 0.7);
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
            .story-grid {
                grid-template-columns: 1fr;
                gap: 40px;
            }
            .story-visual {
                order: -1;
            }
            .container-custom {
                width: min(100% - 48px, 100%);
            }
        }

        @media (max-width: 767px) {
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            .about-section {
                padding: 60px 0;
            }
            .cta-card {
                padding: 40px 24px;
            }
        }
    </style>
@endsection

@section('content')
    <main class="about-section">
        <div class="container-custom">
            
            <!-- Hero Header -->
            <div class="about-hero">
                <span class="about-tag">Who We Are</span>
                <h1 class="about-title">Modernizing Retail & Service Operations in East Africa</h1>
                <p class="about-subtitle">
                    StockFlowKP is a next-generation SaaS platform engineered to help merchants, small dukas, and service centers manage sales, control inventory, and scale their businesses effortlessly.
                </p>
            </div>

            <!-- Our Story Section -->
            <div class="story-grid">
                <div class="story-text">
                    <h2>Our Mission</h2>
                    <p>
                        East Africa's retail and service landscape is dynamic, fast-paced, and driven by hard-working entrepreneurs. Yet, many businesses still struggle with outdated paper logs, branch isolation, and stock discrepancies.
                    </p>
                    <p>
                        At StockFlowKP, our mission is to eliminate these barriers. We build state-of-the-art digital tools that bridge the gap between offline operations and cloud-based analytics, providing real-time data sync, secure offline billing capabilities, and branch isolation scopes.
                    </p>
                    <p>
                        Whether you are running a single POS shop or managing a network of branches across regions, StockFlowKP empowers you to work smarter, reduce leakage, and make data-backed business decisions.
                    </p>
                </div>
                
                <div class="story-visual">
                    <!-- Pure CSS/SVG Mockup Illustration representing smart statistics and dashboards -->
                    <svg viewBox="0 0 400 300" width="100%" height="auto" style="max-height: 280px;">
                        <!-- Background Grid -->
                        <rect x="0" y="0" width="400" height="300" fill="#f8fafc" rx="16"/>
                        <path d="M 20,50 L 380,50 M 20,100 L 380,100 M 20,150 L 380,150 M 20,200 L 380,200 M 20,250 L 380,250" stroke="#e2e8f0" stroke-width="1.5" stroke-dasharray="4"/>
                        
                        <!-- Graph Line 1 (Primary Blue) -->
                        <path d="M 40,240 Q 100,160 160,200 T 280,110 T 360,60" fill="none" stroke="var(--primary)" stroke-width="4" stroke-linecap="round"/>
                        <circle cx="360" cy="60" r="6" fill="var(--primary)"/>
                        
                        <!-- Graph Line 2 (Orange) -->
                        <path d="M 40,260 Q 110,210 180,240 T 290,160 T 360,120" fill="none" stroke="var(--orange)" stroke-width="3" stroke-linecap="round"/>
                        
                        <!-- Decorative Stats Box -->
                        <rect x="60" y="40" width="120" height="60" rx="10" fill="#ffffff" filter="drop-shadow(0 4px 10px rgba(7,19,63,0.04))"/>
                        <text x="75" y="62" font-family="'Inter', sans-serif" font-weight="700" font-size="10" fill="#07133f">WEEKLY SALES</text>
                        <text x="75" y="82" font-family="'Inter', sans-serif" font-weight="800" font-size="16" fill="var(--primary)">+42.3%</text>
                        
                        <!-- Another Stats Box -->
                        <rect x="230" y="180" width="110" height="50" rx="10" fill="#ffffff" filter="drop-shadow(0 4px 10px rgba(7,19,63,0.04))"/>
                        <text x="245" y="198" font-family="'Inter', sans-serif" font-weight="700" font-size="9" fill="#07133f">UPTIME</text>
                        <text x="245" y="218" font-family="'Inter', sans-serif" font-weight="800" font-size="14" fill="#10b981">99.98%</text>
                    </svg>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number">5K<span>+</span></div>
                    <div class="stat-label">Businesses Registered</div>
                    <div class="stat-desc">Dukas, warehouses, and POS branches.</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">1.2M<span>+</span></div>
                    <div class="stat-label">Transactions Tracked</div>
                    <div class="stat-desc">Securely synced and processed in TZS.</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">99.9<span>%</span></div>
                    <div class="stat-label">Platform Uptime</div>
                    <div class="stat-desc">High reliability for constant operation.</div>
                </div>
            </div>

            <!-- Core Values -->
            <div class="values-section">
                <div class="section-header-centered">
                    <h2>Our Core Values</h2>
                    <p>How we build, interact, and support the businesses that keep our economy moving.</p>
                </div>
                
                <div class="values-grid">
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <h3 class="value-title">Reliability First</h3>
                        <p class="value-desc">Your checkout counter never sleeps. We design StockFlowKP to handle offline conditions and synchronize automatically.</p>
                    </div>
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="bi bi-lightning-charge"></i>
                        </div>
                        <h3 class="value-title">Speed & Precision</h3>
                        <p class="value-desc">Zero lag in inventory lookups, barcodes, or invoices. Every millisecond matters when a customer is at the register.</p>
                    </div>
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="bi bi-people"></i>
                        </div>
                        <h3 class="value-title">Customer-Centric</h3>
                        <p class="value-desc">We listen to store managers and sellers to design clean flows, minimizing the number of clicks required to make a sale.</p>
                    </div>
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="bi bi-lock"></i>
                        </div>
                        <h3 class="value-title">Data Privacy</h3>
                        <p class="value-desc">Your sales data and customer database belong to you. We maintain strict tenant isolation and secure encryptions.</p>
                    </div>
                </div>
            </div>

            <!-- CTA Card -->
            <div class="cta-card">
                <h2 class="cta-title">Ready to Transform Your Business?</h2>
                <p class="cta-desc">Join thousands of businesses that use StockFlowKP to automate their sales, manage team permissions, and scale operations.</p>
                <div class="cta-buttons">
                    <a href="{{ route('register') }}" class="btn-brand">Get Started Free</a>
                    <a href="{{ route('contact') }}" class="btn-brand-outline" style="color: #fff; border-color: rgba(255,255,255,0.4); background: transparent;">Contact Sales</a>
                </div>
            </div>

        </div>
    </main>
@endsection
