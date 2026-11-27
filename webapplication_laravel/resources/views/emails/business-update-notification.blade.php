<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Great News from StockFlowKP</title>
    <style>
        :root {
            --primary: #008080;
            --primary-light: #e6f2f2;
            --secondary: #2563eb;
            --text-main: #1f2937;
            --text-muted: #6b7280;
            --bg: #f9fafb;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.6;
            color: #1f2937;
            margin: 0;
            padding: 0;
            background-color: #f9fafb;
        }

        .wrapper {
            width: 100%;
            padding: 40px 0;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        .header {
            background: linear-gradient(135deg, #008080 0%, #006666 100%);
            padding: 48px 32px;
            text-align: center;
            color: #ffffff;
        }

        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }

        .header p {
            margin-top: 8px;
            opacity: 0.9;
            font-size: 16px;
        }

        .content {
            padding: 40px 32px;
        }

        .greeting {
            font-size: 20px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 16px;
        }

        .feature-card {
            background: #f3f4f6;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
            border-left: 4px solid #008080;
        }

        .feature-header {
            font-weight: 700;
            color: #008080;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
        }

        .stats-badge {
            display: inline-block;
            padding: 4px 12px;
            background: #e6f2f2;
            color: #008080;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        .button-container {
            text-align: center;
            margin: 32px 0;
        }

        .button {
            display: inline-block;
            padding: 16px 32px;
            background-color: #008080;
            color: #ffffff !important;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 700;
            font-size: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s;
        }

        .contact-box {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            padding: 20px;
            margin-top: 32px;
            text-align: center;
        }

        .contact-title {
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 12px;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .contact-link {
            color: #008080;
            text-decoration: none;
            font-weight: 600;
            margin: 0 10px;
        }

        .footer {
            padding: 32px;
            text-align: center;
            background: #f9fafb;
            border-top: 1px solid #eeeeee;
        }

        .footer p {
            margin: 4px 0;
            font-size: 13px;
            color: #6b7280;
        }

        @media (max-width: 600px) {
            .container {
                margin: 0 10px;
            }

            .contact-link {
                display: block;
                margin: 8px 0;
            }
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="container">
            <div class="header">
                <h1>{{ $title ?? 'StockFlowKP Evolution' }}</h1>
                <p>{{ $title ? 'Special Announcement' : 'Scaling your success with smarter tools' }}</p>
            </div>

            <div class="content">
                <div class="stats-badge">{{ $title ? 'Broadcast Update' : 'System Intelligence Update' }}</div>
                <div class="greeting">Hello {{ $business->name }},</div>

                @if($customMessage)
                <div class="broadcast-content" style="margin-bottom: 24px;">
                    {!! nl2br(e($customMessage)) !!}
                </div>
                @else
                <p>We’ve been hard at work building the next generation of business management tools, and we want to ensure <strong>{{ $business->name }}</strong> is part of this evolution.</p>

                <div class="feature-card">
                    <div class="feature-header">✨ What's New for You</div>
                    <p style="margin: 0; font-size: 14px; color: #4b5563;">We’ve introduced a <strong>Premium POS Micro-interaction engine</strong> and <strong>Smart Branch Selection</strong> to make your daily operations 3x faster.</p>
                </div>

                <p>We noticed you’ve been testing the platform on a trial. To help you fully transition to a growth-ready setup, we’ve unlocked exclusive early-access insights on your dashboard.</p>
                @endif

                <div style="margin: 24px 0; border-top: 1px solid #f3f4f6; padding-top: 24px;">
                    <div style="font-weight: 700; font-size: 14px; color: #9ca3af; text-transform: uppercase; margin-bottom: 16px; text-align: center;">Recent Platform Enhancements</div>
                    <table width="100%" cellspacing="0" cellpadding="0">
                        <tr>
                            <td width="50%" style="padding-right: 8px;">
                                <div style="background: #fdf2f8; border-radius: 12px; padding: 16px; border: 1px solid #fce7f3; text-align: center;">
                                    <div style="font-size: 20px;">🚀</div>
                                    <div style="font-weight: 700; color: #be185d; font-size: 13px;">Speed Engine</div>
                                    <div style="font-size: 11px; color: #4b5563;">Rapid POS Response</div>
                                </div>
                            </td>
                            <td width="50%" style="padding-left: 8px;">
                                <div style="background: #eff6ff; border-radius: 12px; padding: 16px; border: 1px solid #dbeafe; text-align: center;">
                                    <div style="font-size: 20px;">📊</div>
                                    <div style="font-weight: 700; color: #1d4ed8; font-size: 13px;">Analytics 2.0</div>
                                    <div style="font-size: 11px; color: #4b5563;">Deep-dive Tracking</div>
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="button-container">
                    <a href="{{ config('app.url') }}" class="button">Resume Your Journey</a>
                </div>

                <div class="contact-box">
                    <div class="contact-title">Need Assistance? Talk to Us</div>
                    <a href="https://wa.me/255622080947" class="contact-link">🟢 WhatsApp: 0622080947</a>
                    <a href="mailto:info@stockflowkp.online" class="contact-link">📩 Email: info@stockflowkp.online</a>
                </div>
            </div>

            <div class="footer">
                <p><strong>StockFlowKP HQ</strong></p>
                <p>Your partner in smart inventory & POS management</p>
                <div style="margin-top: 16px; opacity: 0.5;">
                    &copy; {{ date('Y') }} StockFlowKP. Modern tools for modern growth.
                </div>
            </div>
        </div>
    </div>
</body>

</html>