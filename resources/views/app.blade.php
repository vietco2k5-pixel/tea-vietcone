<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="google-login" content="{{ \App\Http\Controllers\Auth\GoogleAuthController::enabled() ? '1' : '0' }}">
    <title>Chè Việt Tân Cương</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <meta name="theme-color" content="#0a5a36">
    @vite(['resources/css/app.css', 'resources/js/main.ts'])
</head>
<body class="bg-paper text-ink antialiased">
    <div id="app"></div>
</body>
</html>
