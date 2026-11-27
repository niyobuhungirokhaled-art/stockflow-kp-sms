@extends('layouts.landing')

@section('title', 'Terms of Service — StockFlowKP')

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
        .policy-section {
            padding: 80px 0;
            background: radial-gradient(circle at 10% 20%, rgba(21, 87, 246, 0.02), transparent 45%),
                        radial-gradient(circle at 90% 80%, rgba(255, 122, 0, 0.02), transparent 45%),
                        #f8fafc;
            position: relative;
            overflow: hidden;
        }

        .container-custom {
            width: min(100% - 96px, 860px);
            margin-inline: auto;
            position: relative;
            z-index: 2;
        }

        /* Hero Text Styles */
        .policy-hero {
            text-align: center;
            margin-bottom: 50px;
        }

        .policy-tag {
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

        .policy-title {
            color: var(--navy);
            font-size: clamp(2.2rem, 4.5vw, 3.2rem);
            font-weight: 800;
            letter-spacing: -.03em;
            line-height: 1.15;
            margin-bottom: 15px;
        }

        .policy-date {
            color: var(--muted);
            font-size: 1rem;
            font-weight: 600;
        }

        /* Card Content */
        .policy-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 24px;
            padding: 50px;
            box-shadow: 0 20px 40px rgba(7, 19, 63, 0.02);
        }

        .policy-card h2 {
            font-size: 1.45rem;
            font-weight: 800;
            color: var(--navy);
            margin-top: 35px;
            margin-bottom: 15px;
            letter-spacing: -0.02em;
        }

        .policy-card h2:first-of-type {
            margin-top: 0;
        }

        .policy-card p {
            color: #475569;
            font-size: 1.05rem;
            line-height: 1.7;
            margin-bottom: 20px;
        }

        .policy-card ul {
            padding-left: 20px;
            margin-bottom: 25px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .policy-card ul li {
            color: #475569;
            font-size: 1rem;
            line-height: 1.6;
        }

        .policy-card ul li strong {
            color: var(--navy);
        }

        /* Responsive Breakpoints */
        @media (max-width: 767px) {
            .policy-section {
                padding: 60px 0;
            }
            .policy-card {
                padding: 30px 20px;
            }
            .container-custom {
                width: min(100% - 48px, 100%);
            }
        }
    </style>
@endsection

@section('content')
    <main class="policy-section">
        <div class="container-custom">
            
            <!-- Hero Header -->
            <div class="policy-hero">
                <span class="policy-tag">Legal Terms</span>
                <h1 class="policy-title">Terms of Service</h1>
                <div class="policy-date">Last Updated: April 24, 2026</div>
            </div>

            <!-- Content Card -->
            <div class="policy-card">
                <p>Welcome to StockFlowKP. By accessing or using our application and website, you agree to comply with and be bound by the following Terms of Service.</p>

                <h2>1. Acceptance of Terms</h2>
                <p>By registering for an account or using our services, you acknowledge that you have read, understood, and agree to be bound by these terms. If you do not agree, please do not use our services.</p>

                <h2>2. Account Responsibilities</h2>
                <ul>
                    <li><strong>Security:</strong> You are responsible for safeguarding your login credentials and for any activities or actions under your account.</li>
                    <li><strong>Accuracy:</strong> You must provide accurate and complete information when creating your account and utilizing the inventory management tools.</li>
                </ul>

                <h2>3. Acceptable Use</h2>
                <p>You agree not to use the StockFlowKP platform for any unlawful purpose or in a manner that could damage, disable, overburden, or impair the service. Any fraudulent activities or unauthorized access attempts will result in account termination.</p>

                <h2>4. Service Modifications</h2>
                <p>We reserve the right to modify, suspend, or discontinue any part of the service at any time without prior notice. We may also update these terms from time to time.</p>

                <h2>5. Contact Us</h2>
                <p>If you have any questions about these Terms of Service, please contact us at <a href="mailto:support@stockflowkp.online" style="color: var(--primary); text-decoration: none; font-weight: 600;">support@stockflowkp.online</a> or through our <a href="{{ route('contact') }}" style="color: var(--primary); text-decoration: none; font-weight: 600;">Contact Page</a>.</p>
            </div>

        </div>
    </main>
@endsection
