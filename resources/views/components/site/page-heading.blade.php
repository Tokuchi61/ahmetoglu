@props(['title', 'description' => null])
<section class="border-b border-slate-200 bg-mist py-12 sm:py-16">
    <div class="site-container">
        <nav aria-label="İçerik yolu" class="mb-5 text-sm wrap-anywhere text-slate-600"><a href="{{ route('home') }}" class="inline-flex min-h-8 items-center hover:text-electric">Ana Sayfa</a><span class="mx-3" aria-hidden="true">/</span><span aria-current="page">{{ $title }}</span></nav>
        <h1 class="section-title max-w-4xl">{{ $title }}</h1>
        @if($description)<p class="mt-5 max-w-2xl text-base leading-8 text-slate-600">{{ $description }}</p>@endif
    </div>
</section>
