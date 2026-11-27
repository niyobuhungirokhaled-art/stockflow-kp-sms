<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8fafc;
            color: #333;
            margin: 0;
            padding: 20px;
        }
        .container {
            background-color: #ffffff;
            border-radius: 8px;
            padding: 30px;
            max-width: 600px;
            margin: 0 auto;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0b9e59;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .header h2 {
            color: #0b9e59;
            margin: 0;
        }
        .content p {
            line-height: 1.6;
        }
        .details-box {
            background-color: #f1f5f9;
            border-radius: 6px;
            padding: 15px;
            margin: 20px 0;
        }
        .details-box p {
            margin: 5px 0;
        }
        .message-box {
            border-left: 4px solid #0b9e59;
            padding-left: 15px;
            margin-top: 20px;
            font-style: italic;
            color: #475569;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>New Contact Message</h2>
            <p>{{ $branch ? $branch->name : 'StockFlow Storefront' }}</p>
        </div>

        <div class="content">
            <p>Habari,</p>
            <p>Kuna ujumbe mpya umetumwa kupitia duka lako la mtandaoni. Hizi hapa ni taarifa za mteja aliyewasiliana nawe:</p>

            <div class="details-box">
                <p><strong>Jina la Mteja:</strong> {{ $contactData['name'] }}</p>
                <p><strong>Barua Pepe:</strong> <a href="mailto:{{ $contactData['email'] }}">{{ $contactData['email'] }}</a></p>
                @if(!empty($contactData['phone']))
                    <p><strong>Namba ya Simu:</strong> <a href="tel:{{ $contactData['phone'] }}">{{ $contactData['phone'] }}</a></p>
                @endif
                <p><strong>Kichwa cha Habari:</strong> {{ $contactData['subject'] }}</p>
            </div>

            <h3>Ujumbe:</h3>
            <div class="message-box">
                {!! nl2br(e($contactData['message'])) !!}
            </div>

            <p style="margin-top: 30px;">Tafadhali wasiliana na mteja huyu haraka iwezekanavyo kujibu hitaji lake.</p>
        </div>

        <div class="footer">
            <p>&copy; {{ date('Y') }} StockFlow KP. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
