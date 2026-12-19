<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>İstek sınırına ulaşıldı</title>
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-dvh place-items-center bg-mist p-5 text-ink">
    <main class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-9">
        <h1 class="text-2xl font-semibold">Biraz bekleyip tekrar deneyin</h1>
        <p class="mt-4 leading-7 text-slate-600">Kısa sürede çok sayıda dosya isteği gönderildi. Bir dakika sonra tekrar deneyebilirsiniz.</p>
        <nav class="mt-6 flex flex-wrap gap-3" aria-label="Devam bağlantıları">
            <a class="inline-flex min-h-11 items-center rounded-lg bg-electric px-4 font-semibold text-white" href="{{ route('catalog.index') }}">Kataloglara dön</a>
            <a class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-4 font-semibold" href="{{ route('home') }}">Ana sayfa</a>
        </nav>
    </main>
</body>
</html>
