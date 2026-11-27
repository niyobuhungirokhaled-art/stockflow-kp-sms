<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to StockFlow KP</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800;900&display=swap');
        body {
            font-family: 'Inter', Helvetica, Arial, sans-serif;
            background-color: #F8FAFC;
            margin: 0;
            padding: 20px 0;
            color: #0F172A;
            -webkit-font-smoothing: antialiased;
        }
        .wrapper {
            max-width: 680px;
            margin: 0 auto;
            padding: 0 20px;
        }
        .header {
            display: table;
            width: 100%;
            margin-bottom: 20px;
        }
        .logo-section {
            display: table-cell;
            vertical-align: middle;
        }
        .logo-text {
            font-size: 22px;
            font-weight: 900;
            color: #0F172A;
        }
        .logo-text span {
            color: #F97316;
        }
        .view-browser {
            display: table-cell;
            vertical-align: middle;
            text-align: right;
            font-size: 12px;
            color: #64748B;
            text-decoration: underline;
        }
        .hero {
            background-color: #E0E7FF;
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
        }
        .hero-content {
            max-width: 320px;
            position: relative;
            z-index: 2;
        }
        .hero h1 {
            color: #1E3A8A;
            font-size: 36px;
            font-weight: 900;
            margin: 0 0 20px 0;
            line-height: 1.1;
        }
        .hero h1 span {
            color: #F97316;
        }
        .hero p {
            margin: 0 0 10px 0;
            font-size: 15px;
            color: #334155;
            line-height: 1.6;
        }
        .hero-img {
            position: absolute;
            right: -40px;
            top: 20px;
            width: 340px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            z-index: 1;
        }
        .card {
            background-color: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 24px;
        }
        .card-header {
            font-size: 16px;
            font-weight: 800;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        .info-grid {
            width: 100%;
            border-collapse: collapse;
        }
        .info-grid td {
            padding: 12px 10px;
            vertical-align: top;
            width: 33.33%;
        }
        .info-label {
            font-size: 12px;
            color: #64748B;
            margin-bottom: 4px;
            display: block;
        }
        .info-value {
            font-size: 14px;
            font-weight: 700;
            color: #0F172A;
        }
        .pill {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 100px;
            font-size: 11px;
            font-weight: 800;
        }
        .pill-green {
            background-color: #DCFCE7;
            color: #16A34A;
        }
        .pill-blue {
            background-color: #EFF6FF;
            color: #2563EB;
        }
        .features-title {
            text-align: center;
            font-size: 16px;
            font-weight: 800;
            margin-bottom: 20px;
            color: #0F172A;
        }
        .features-title span {
            color: #CBD5E1;
            margin: 0 15px;
        }
        .features-grid {
            text-align: center;
            margin-bottom: 24px;
        }
        .feature-box {
            display: inline-block;
            width: 105px;
            height: 110px;
            background-color: #F8FAFC;
            border: 1px solid #F1F5F9;
            border-radius: 12px;
            margin: 5px;
            padding: 15px 5px;
            box-sizing: border-box;
            vertical-align: top;
        }
        .feature-box img {
            height: 28px;
            margin-bottom: 10px;
        }
        .feature-box p {
            margin: 0;
            font-size: 11px;
            font-weight: 700;
            color: #334155;
            line-height: 1.3;
        }
        
        .security-banner {
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 24px;
            display: table;
            width: 100%;
            box-sizing: border-box;
            margin-bottom: 24px;
        }
        .security-banner td {
            vertical-align: middle;
        }
        
        .cta-section {
            background-color: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            padding: 35px 20px;
            text-align: center;
            margin-bottom: 24px;
        }
        .btn-primary {
            display: inline-block;
            background-color: #2563EB;
            color: #FFFFFF;
            font-weight: 700;
            font-size: 15px;
            text-decoration: none;
            padding: 14px 40px;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        .footer {
            background-color: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            padding: 30px;
            font-size: 12px;
        }
        .footer-grid {
            width: 100%;
            margin-bottom: 30px;
        }
        .footer-grid td {
            vertical-align: top;
        }
        .social-icons a {
            display: inline-block;
            width: 30px;
            height: 30px;
            background-color: #F1F5F9;
            border-radius: 50%;
            text-align: center;
            line-height: 30px;
            color: #475569;
            text-decoration: none;
            margin-right: 5px;
            font-weight: bold;
        }
        .footer-bottom {
            border-top: 1px solid #E2E8F0;
            padding-top: 25px;
            text-align: center;
            color: #64748B;
        }
        .footer-bottom p {
            margin: 5px 0;
        }
    </style>
</head>
<body>

<div class="wrapper">
    <!-- Header -->
    <div class="header">
        <div class="logo-section">
            <!-- Simulated S Logo shape for email -->
            <span style="display:inline-block; background: linear-gradient(135deg, #F97316, #2563EB); color: #fff; width: 30px; height: 30px; text-align: center; line-height: 30px; border-radius: 8px; font-weight: bold; margin-right: 8px; vertical-align: middle;">S</span>
            <span class="logo-text" style="vertical-align: middle;">STOCKFLOW <span>KP</span></span>
        </div>
        <div class="view-browser">
            <a href="#" style="color: #64748B;">View in browser</a>
        </div>
    </div>

    <!-- Hero Section -->
    <div class="hero">
        <!-- Mockup Image on Right -->
        <!-- We use a placeholder image for the dashboard mockup, or a stylized fallback if image is blocked -->
        <img src="https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=400&q=80" alt="Dashboard Preview" class="hero-img" style="object-fit: cover;">
        
        <div class="hero-content">
            <h1>Welcome to<br>StockFlow <span>KP</span>!</h1>
            <p>Hi <strong>{{ $owner->name }}</strong>,</p>
            <p>Thank you for choosing StockFlow KP. Your account has been successfully created and your business is now ready to start managing inventory, sales, purchases, and reports from one powerful platform.</p>
        </div>
    </div>

    <!-- Account Information -->
    <div class="card">
        <div class="card-header">
            <span style="display:inline-block; width:28px; height:28px; background-color:#EFF6FF; border-radius:50%; text-align:center; line-height:28px; margin-right:10px; color:#2563EB; font-size:16px;">👤</span> Account Information
        </div>
        <table class="info-grid">
            <tr>
                <td>
                    <span class="info-label">🏠 Business Name</span>
                    <span class="info-value">{{ $business->name }}</span>
                </td>
                <td>
                    <span class="info-label">🏢 Business Category</span>
                    <span class="info-value">{{ $business->category->name ?? 'Retail' }}</span>
                </td>
                <td>
                    <span class="info-label">📅 Registration Date</span>
                    <span class="info-value">{{ now()->format('d F Y') }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="info-label">💼 Business Type</span>
                    <span class="info-value">Retail</span>
                </td>
                <td>
                    <span class="info-label">✉️ Email Address</span>
                    <span class="info-value" style="color: #0F172A; text-decoration: none;">{{ $owner->email }}</span>
                </td>
                <td>
                    <span class="info-label">✓ Account Status</span>
                    <span class="pill pill-green">Active</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="info-label">📞 Phone Number</span>
                    <span class="info-value">{{ $owner->phone ?? 'N/A' }}</span>
                </td>
                <td>
                    <span class="info-label">👤 Subscription Plan</span>
                    <span class="pill pill-blue">Premium Plan</span>
                </td>
                <td></td>
            </tr>
        </table>
    </div>

    <!-- What You Can Do Now -->
    <div class="features-title">
        <span>──────</span> What You Can Do Now <span>──────</span>
    </div>
    
    <div class="features-grid">
        <!-- Recreating the 8 items with emojis as placeholders for icons to guarantee they render in email -->
        <div class="feature-box" style="border-top: 3px solid #2563EB;">
            <div style="font-size: 28px; margin-bottom: 8px;">📦</div>
            <p>Manage Products & Inventory</p>
        </div>
        <div class="feature-box" style="border-top: 3px solid #16A34A;">
            <div style="font-size: 28px; margin-bottom: 8px;">🛒</div>
            <p>Process<br>Sales<br>(POS)</p>
        </div>
        <div class="feature-box" style="border-top: 3px solid #9333EA;">
            <div style="font-size: 28px; margin-bottom: 8px;">🛍️</div>
            <p>Manage<br>Purchases</p>
        </div>
        <div class="feature-box" style="border-top: 3px solid #F97316;">
            <div style="font-size: 28px; margin-bottom: 8px;">💳</div>
            <p>Track<br>Expenses</p>
        </div>
        <div class="feature-box" style="border-top: 3px solid #3B82F6;">
            <div style="font-size: 28px; margin-bottom: 8px;">🏪</div>
            <p>Create Multiple Branches</p>
        </div>
        <div class="feature-box" style="border-top: 3px solid #E11D48;">
            <div style="font-size: 28px; margin-bottom: 8px;">👥</div>
            <p>Manage Customers & Suppliers</p>
        </div>
        <div class="feature-box" style="border-top: 3px solid #0D9488;">
            <div style="font-size: 28px; margin-bottom: 8px;">📈</div>
            <p>Generate<br>Reports</p>
        </div>
        <div class="feature-box" style="border-top: 3px solid #EAB308;">
            <div style="font-size: 28px; margin-bottom: 8px;">⏱️</div>
            <p>Monitor Your Business in Real-Time</p>
        </div>
    </div>

    <!-- Security Banner -->
    <table class="security-banner">
        <tr>
            <td style="width: 70px; text-align: center;">
                <span style="font-size: 40px; color: #2563EB;">🛡️</span>
            </td>
            <td>
                <h4 style="margin: 0 0 6px 0; font-size: 15px; color: #0F172A;">Secure Your Account</h4>
                <p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;">
                    For your security, please keep your login credentials private.<br>
                    If you did not create this account, please contact our support team immediately.
                </p>
            </td>
        </tr>
    </table>

    <!-- Call to Action -->
    <div class="cta-section">
        <h3 style="margin: 0 0 10px 0; font-size: 18px; color: #0F172A;">Ready to get started?</h3>
        <p style="margin: 0 0 10px 0; font-size: 14px; color: #64748B;">Click the button below to access your account.</p>
        <a href="{{ config('app.url') }}" class="btn-primary">Login to StockFlow KP &gt;</a>
    </div>

    <!-- Footer -->
    <div class="footer">
        <table class="footer-grid">
            <tr>
                <td style="width: 65%;">
                    <strong style="color: #0F172A; font-size: 14px;">Need Help?</strong><br>
                    <p style="margin: 8px 0; color: #64748B;">Our support team is always ready to help you.</p>
                    <p style="margin: 0; color: #64748B;">
                        <span style="color: #2563EB;">✉️</span> support@stockflowkp.com &nbsp;
                        <span style="color: #2563EB;">🌐</span> www.stockflowkp.com
                    </p>
                </td>
                <td style="text-align: right;">
                    <strong style="color: #0F172A; font-size: 14px; display: block; margin-bottom: 12px;">Follow us</strong>
                    <div class="social-icons">
                        <a href="#">f</a>
                        <a href="#">t</a>
                        <a href="#">in</a>
                        <a href="#">y</a>
                    </div>
                </td>
            </tr>
        </table>
        
        <div class="footer-bottom">
            <p>Thank you for trusting StockFlow KP.</p>
            <p>We are excited to help your business grow.</p>
            <p style="color: #0F172A; font-weight: 800; margin-top: 15px;">❤️ The StockFlow KP Team</p>
            <p style="font-style: italic; margin-top: 8px;">Manage Your Business Smarter, Faster, Better.</p>
        </div>
    </div>

</div>

</body>
</html>