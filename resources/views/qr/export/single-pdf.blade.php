<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $qrCode->title ?: 'QR Code' }} - QRMASTER Export</title>
    <style>
        @page {
            margin: 20mm;
            size: a4 portrait;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #0f172a;
            margin: 0;
            padding: 0;
            background-color: #ffffff;
            text-align: center;
        }
        .header {
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid #e2e8f0;
        }
        .app-title {
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #4f46e5;
            margin-bottom: 4px;
        }
        .qr-title {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 6px 0;
        }
        .meta-badges {
            font-size: 11px;
            color: #64748b;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            background: #f1f5f9;
            color: #334155;
            font-weight: 600;
            margin: 0 4px;
        }
        .badge-dynamic {
            background: #e0e7ff;
            color: #3730a3;
        }
        .qr-container {
            margin: 30px auto;
            display: inline-block;
            padding: 20px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .qr-container svg {
            display: block;
            margin: 0 auto;
            max-width: 320px;
            max-height: 320px;
        }
        .destination-box {
            max-width: 480px;
            margin: 20px auto 0 auto;
            padding: 12px 18px;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px dashed #cbd5e1;
            font-size: 12px;
            word-break: break-all;
            color: #475569;
        }
        .destination-label {
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 1px;
            color: #64748b;
            margin-bottom: 4px;
        }
        .footer {
            margin-top: 40px;
            font-size: 10px;
            color: #94a3b8;
            border-top: 1px solid #f1f5f9;
            padding-top: 16px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="app-title">QRMASTER Studio</div>
        <h1 class="qr-title">{{ $qrCode->title ?: 'Personal QR Code' }}</h1>
        <div class="meta-badges">
            <span class="badge {{ $qrCode->is_dynamic ? 'badge-dynamic' : '' }}">{{ $qrCode->is_dynamic ? 'Dynamic QR' : 'Static QR' }}</span>
            <span class="badge">Type: {{ strtoupper($qrCode->type) }}</span>
            <span class="badge">ID: {{ $qrCode->public_id }}</span>
        </div>
    </div>

    <div class="qr-container">
        {!! $svg !!}
    </div>

    <div class="destination-box">
        <div class="destination-label">{{ $qrCode->is_dynamic ? 'Destination URL' : 'Embedded Payload' }}</div>
        <div>{{ $qrCode->destination_url ?: $qrCode->static_payload }}</div>
        @if($qrCode->is_dynamic)
            <div style="margin-top: 6px; font-size: 11px; color: #4f46e5; font-weight: 600;">
                Short URL: {{ $qrCode->short_url }}
            </div>
        @endif
    </div>

    <div class="footer">
        Generated with QRMASTER Personal Studio &bull; {{ now()->format('M d, Y h:i A') }}
    </div>
</body>
</html>
