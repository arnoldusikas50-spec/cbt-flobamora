<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance - {{ $app_name }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #333;
        }
        .card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 48px;
            max-width: 480px;
            text-align: center;
            width: 90%;
        }
        .icon {
            font-size: 64px;
            margin-bottom: 20px;
            display: block;
        }
        h1 {
            color: #1a1a1a;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 12px;
        }
        p {
            color: #666;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 24px;
        }
        .until {
            color: #888;
            font-size: 14px;
            margin-bottom: 32px;
        }
        .until strong {
            color: #764ba2;
        }
        .app-name {
            font-size: 12px;
            color: #aaa;
            margin-top: 32px;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="card">
        <span class="icon">🔧</span>
        <h1>Sedang dalam Pemeliharaan</h1>
        <p>{{ $message }}</p>
        @if($maintenance_until)
            <div class="until">Akan kembali pada: <strong>{{ $maintenance_until }}</strong></div>
        @endif
        <div class="app-name">{{ $app_name }}</div>
    </div>
</body>
</html>
