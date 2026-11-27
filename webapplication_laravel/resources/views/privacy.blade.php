@extends('layouts.landing')

@section('title', 'Privacy Policy — StockFlowKP')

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
                <h1 class="policy-title">Privacy Policy</h1>
                <div class="policy-date">Last Updated: April 24, 2026</div>
            </div>

            <!-- Content Card -->
            <div class="policy-card">
                <p>At StockFlowKP, we are committed to protecting your privacy and ensuring the security of your business and personal information. This Privacy Policy explains how we collect, use, and protect your data when you use the StockFlowKP application and website.</p>

                <h2>1. Information We Collect</h2>
                <p>We collect information that you provide directly to us when you create an account, manage your business, or communicate with our support team. This includes:</p>
                <ul>
                    <li><strong>Account Information:</strong> Name, email address, business name, and contact details.</li>
                    <li><strong>Business Data:</strong> Inventory records, sales transactions, supplier information, and staff details.</li>
                    <li><strong>Usage Data:</strong> Information about how you interact with our services, including device information and access logs.</li>
                </ul>

                <h2>2. How We Use Your Information</h2>
                <p>We use the collected data to provide and improve our services, including:</p>
                <ul>
                    <li>Managing your inventory and sales records.</li>
                    <li>Processing transactions and generating business reports.</li>
                    <li>Providing technical support and responding to inquiries.</li>
                    <li>Ensuring the security and integrity of our platform.</li>
                </ul>

                <h2>3. Data Sharing and Security</h2>
                <p>We do not sell your personal or business data to third parties. We implement industry-standard security measures to protect your information against unauthorized access, alteration, or disclosure.</p>

                <h2>4. Your Rights</h2>
                <p>You have the right to access, update, or delete your personal information at any time. You can manage your account settings through the StockFlowKP dashboard.</p>

                <h2>5. Contact Us</h2>
                <p>If you have any questions about this Privacy Policy, please contact us at <a href="mailto:support@stockflowkp.online" style="color: var(--primary); text-decoration: none; font-weight: 600;">support@stockflowkp.online</a> or through our <a href="{{ route('contact') }}" style="color: var(--primary); text-decoration: none; font-weight: 600;">Contact Page</a>.</p>
            </div>

        </div>
    </main>
@endsection