<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="google-login" content="{{ \App\Http\Controllers\Auth\GoogleAuthController::enabled() ? '1' : '0' }}">
    <title>Chè Việt Tân Cương</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Lora:wght@500;600;700&display=swap&subset=vietnamese" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/main.ts'])
</head>
<body class="bg-cream-50 text-ink-900 antialiased">
    <div id="app"></div>
</body>
</html>
