@props(['title' => 'Masuk ke NutriCoach'])

<!DOCTYPE html>
<html class="light" lang="id">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>{{ $title }} — NutriCoach Dasbor Pelatih</title>
    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link crossorigin href="https://fonts.gstatic.com" rel="preconnect">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-background text-on-surface antialiased min-h-screen flex flex-col justify-center py-10 px-4">
    <div class="relative w-full max-w-md mx-auto">
        <!-- Ambient Top Glow -->
        <div class="pointer-events-none absolute -top-12 left-1/2 -translate-x-1/2 w-72 h-36 bg-primary-container/15 rounded-full blur-3xl"></div>

        {{ $slot }}
    </div>
</body>
</html>
