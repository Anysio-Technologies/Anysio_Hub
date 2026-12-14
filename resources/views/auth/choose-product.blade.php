<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Create account · {{ config('app.name', 'Anysio') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('image/anysio_logo.png') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-gray-100 font-sans text-gray-900 antialiased">
        <header class="border-b border-gray-100 bg-white">
            <div class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-3 px-4 sm:px-6">
                <a href="{{ route('welcome') }}" class="flex items-center gap-2">
                    <x-application-logo class="h-9 w-auto" />
                    <span class="text-sm font-bold uppercase tracking-wider text-slate-900">Anysio</span>
                </a>
                <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-indigo-600 hover:text-indigo-900">Sign in</a>
            </div>
        </header>

        <main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14">
            <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Which product do you need?</h1>
            <p class="mt-3 max-w-2xl text-lg text-gray-600">Each product has its own sign-up form. All of them create the same Anysio account, so you sign in once for everything.</p>

            <div class="mt-8 grid gap-6 sm:grid-cols-2">
                @forelse ($products as $product)
                    @php $asks = config('hub.sign_up_asks.'.$product->key, []); @endphp
                    <article class="flex flex-col rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="text-xl font-semibold text-slate-800">{{ $product->name }}</h2>
                            @unless ($product->isLive())
                                <x-ui.badge :status="$product->status" />
                            @endunless
                        </div>
                        @if ($product->tagline)
                            <p class="mt-1 font-medium text-indigo-700">{{ $product->tagline }}</p>
                        @endif

                        <div class="flex-1">
                            @if ($product->isLive() && $asks)
                                <p class="mt-5 text-xs font-semibold uppercase tracking-wider text-gray-600">Its form asks for</p>
                                <ul class="mt-2 list-disc space-y-1 ps-5 text-gray-700">
                                    @foreach ($asks as $ask)
                                        <li>{{ $ask }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="mt-3 text-gray-600">{{ $product->description }}</p>
                            @endif
                        </div>

                        @if ($product->isLive())
                            <a href="{{ route('register.product', $product->key) }}" class="mt-6 inline-flex min-h-11 items-center self-start rounded-md bg-indigo-600 px-5 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">Sign up for {{ $product->name }}</a>
                        @endif
                    </article>
                @empty
                    <p class="text-gray-600">Products are coming soon.</p>
                @endforelse
            </div>

            <p class="mt-8 text-gray-700">Already have an Anysio account? <a href="{{ route('login') }}" class="font-semibold text-indigo-600 underline hover:text-indigo-900">Sign in</a></p>
        </main>
    </body>
</html>
