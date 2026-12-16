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
        <style>
            /* The page scales with the screen: sizes follow the window's width and height, so it fits
               one screen on laptops and large monitors, and scrolls only on phones. */
            .wl-page { min-height: 100vh; min-height: 100dvh; }
            .wl-wrap { width: calc(100% - 2 * clamp(1rem, 4vw, 5rem)); margin-inline: auto; }
            .wl-header { height: clamp(3.5rem, 8vh, 5rem); }
            .wl-logo { height: clamp(1.75rem, 4.5vh, 2.75rem); width: auto; }
            .wl-main { padding-block: clamp(1.25rem, 5vh, 5rem); gap: clamp(1.5rem, 6vh, 5rem); }
            .wl-eyebrow { font-size: clamp(.7rem, min(.9vw, 1.6vh), 1rem); }
            .wl-title { font-size: clamp(1.75rem, min(4.6vw, 8vh), 5.5rem); line-height: 1.08; max-width: 20ch; margin-top: clamp(.5rem, 1.5vh, 1rem); }
            .wl-lead { font-size: clamp(1rem, min(1.4vw, 2.6vh), 1.6rem); max-width: 56ch; margin-top: clamp(.75rem, 2vh, 1.5rem); }
            .wl-grid { gap: clamp(1rem, 2vw, 2.5rem); margin-top: clamp(.75rem, 2vh, 1.5rem); }
            .wl-card { padding: clamp(1.25rem, min(2.2vw, 4vh), 3rem); }
            .wl-card-title { font-size: clamp(1.15rem, min(1.6vw, 3vh), 2rem); }
            .wl-card-text { font-size: clamp(.875rem, min(1vw, 1.9vh), 1.2rem); }
            .wl-footer { padding-block: clamp(.75rem, 2.5vh, 1.5rem); }
        </style>
    </head>
    <body class="wl-page flex flex-col font-sans antialiased bg-gray-50 text-gray-900">
        <header class="shrink-0 bg-white border-b border-gray-100">
            <div class="wl-wrap wl-header flex items-center justify-between gap-3">
                <a href="{{ route('welcome') }}" class="flex items-center gap-2">
                    <x-application-logo class="wl-logo fill-current text-gray-800" />
                    <span class="text-sm font-bold uppercase tracking-wider text-slate-900 lg:text-base">Anysio</span>
                </a>
                <nav class="flex items-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700 lg:text-sm">My products</a>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-semibold text-gray-700 hover:text-indigo-600 lg:text-base">Sign in</a>
                        <a href="{{ route('register') }}" class="inline-flex items-center whitespace-nowrap rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700 lg:text-sm">Create account</a>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="wl-main flex flex-1 flex-col justify-center">
            <section class="wl-wrap">
                <p class="wl-eyebrow font-semibold uppercase tracking-widest text-indigo-600">One account · Every product</p>
                <h1 class="wl-title font-bold tracking-tight text-slate-900">Simple software that runs your business.</h1>
                <p class="wl-lead text-gray-600">Sign in once with your Anysio account and use every Anysio product. Your company details and billing live in one place.</p>
            </section>

            <section class="wl-wrap">
                <h2 class="wl-eyebrow font-bold uppercase tracking-wider text-slate-900">Our products</h2>
                <div @class(["wl-grid grid sm:grid-cols-2", "lg:grid-cols-3" => $products->count() > 2])>
                    @forelse ($products as $product)
                        <article class="wl-card flex flex-col rounded-2xl border border-gray-100 bg-white shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="wl-card-title font-semibold text-slate-800">{{ $product->name }}</h3>
                                @unless ($product->isLive())
                                    <x-ui.badge status="coming_soon" />
                                @endunless
                            </div>
                            @if ($product->tagline)
                                <p class="wl-card-text mt-1 font-medium text-indigo-700">{{ $product->tagline }}</p>
                            @endif
                            <p class="wl-card-text mt-3 flex-1 text-gray-600">{{ $product->description }}</p>
                            @if ($product->isLive())
                                <a href="{{ route('register.product', $product->key) }}" class="wl-card-text mt-5 inline-flex self-start font-semibold text-indigo-600 hover:text-indigo-900">Get started &rarr;</a>
                            @endif
                        </article>
                    @empty
                        <p class="text-sm text-gray-500">Products are coming soon.</p>
                    @endforelse
                </div>
            </section>
        </main>

        <footer class="shrink-0 border-t border-gray-100 bg-white">
            <div class="wl-wrap wl-footer text-xs text-gray-500 lg:text-sm">&copy; {{ date('Y') }} Anysio</div>
        </footer>
    </body>
</html>
