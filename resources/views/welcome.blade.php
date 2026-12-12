<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Anysio · Software for property and business teams</title>
        <meta name="description" content="Anysio builds simple software for Malaysian businesses, starting with Anysio PMS for property and room rental management.">
        <link rel="icon" type="image/png" href="{{ asset('image/anysio_logo.png') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-50 text-gray-900">
        <header class="bg-white border-b border-gray-100">
            <div class="max-w-7xl mx-auto flex h-16 items-center justify-between px-4 sm:px-6 lg:px-8">
                <a href="{{ route('welcome') }}" class="flex items-center gap-2">
                    <x-application-logo class="h-9 w-auto fill-current text-gray-800" />
                    <span class="text-sm font-bold uppercase tracking-wider text-slate-900">Anysio</span>
                </a>
                <nav class="flex items-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700">My products</a>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-semibold text-gray-700 hover:text-indigo-600">Sign in</a>
                        <a href="{{ route('register') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700">Create account</a>
                    @endauth
                </nav>
            </div>
        </header>

        <main>
            <section class="max-w-7xl mx-auto px-4 py-16 sm:px-6 lg:px-8">
                <p class="text-xs font-semibold uppercase tracking-widest text-indigo-600">One account · Every product</p>
                <h1 class="mt-3 max-w-3xl text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">Simple software that runs your business.</h1>
                <p class="mt-4 max-w-2xl text-lg text-gray-600">Sign in once with your Anysio account and use every Anysio product. Your company details and billing live in one place.</p>
            </section>

            <section class="max-w-7xl mx-auto px-4 pb-20 sm:px-6 lg:px-8">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900">Our products</h2>
                <div class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse ($products as $product)
                        <article class="flex flex-col rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="text-xl font-semibold text-slate-800">{{ $product->name }}</h3>
                                @unless ($product->isLive())
                                    <x-ui.badge status="coming_soon" />
                                @endunless
                            </div>
                            @if ($product->tagline)
                                <p class="mt-1 text-sm font-medium text-indigo-700">{{ $product->tagline }}</p>
                            @endif
                            <p class="mt-3 flex-1 text-sm text-gray-600">{{ $product->description }}</p>
                            @if ($product->isLive())
                                <a href="{{ route('register') }}" class="mt-6 inline-flex self-start text-sm font-semibold text-indigo-600 hover:text-indigo-900">Get started &rarr;</a>
                            @endif
                        </article>
                    @empty
                        <p class="text-sm text-gray-500">Products are coming soon.</p>
                    @endforelse
                </div>
            </section>
        </main>

        <footer class="border-t border-gray-100 bg-white">
            <div class="max-w-7xl mx-auto px-4 py-6 text-xs text-gray-500 sm:px-6 lg:px-8">&copy; {{ date('Y') }} Anysio</div>
        </footer>
    </body>
</html>
