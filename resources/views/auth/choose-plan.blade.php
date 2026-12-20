{{--
    "Get started" for a product with packages (product_pages.<key>.hub_signup): choose a package
    first, then the sign-up form opens with its code filled in. Prices are for the visitor's country
    (from their IP address), the same as on the product page.
--}}
<x-guest-layout>
    <p class="text-xs font-semibold uppercase tracking-widest text-indigo-600">{{ $product->name }}</p>
    <h1 class="mb-1 mt-1 text-2xl font-bold text-slate-900">Choose your package</h1>
    <p class="mb-6 text-sm text-gray-500">
        @if ($pricing['fallback'])
            Our standard prices. We couldn't match your location to a country with its own price.
        @else
            Prices in your local currency for <span class="font-semibold text-slate-800">{{ $pricing['country_name'] }}</span>.
        @endif
    </p>

    <ul class="space-y-3">
        @foreach ($pricing['packages'] as $package)
            @continue(blank($package['code']))
            <li>
                <a href="{{ route('register.product', ['product' => $product->key, 'plan' => $package['code']]) }}" data-package="{{ $package['code'] }}"
                    class="block rounded-lg border border-gray-200 p-4 transition hover:border-indigo-400 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <span class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-slate-900">{{ $package['name'] }}</span>
                        @if ($package['trial'])
                            <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold uppercase tracking-wide text-green-800">{{ $package['trial'] }}</span>
                        @endif
                    </span>
                    @if ($package['text'])
                        <span class="mt-1 block text-sm text-gray-600">{{ $package['text'] }}</span>
                    @endif
                    <span class="mt-2 block text-sm text-slate-800"><span class="text-lg font-bold">{{ $package['price'] }}</span> / {{ $package['interval'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 text-sm">
        <a class="underline text-gray-600 hover:text-gray-900" href="{{ route('register.product', ['product' => $product->key, 'plan' => '']) }}">I have a package code</a>
        <a class="underline text-gray-600 hover:text-gray-900" href="{{ route('login') }}">Already have an Anysio account?</a>
    </div>
</x-guest-layout>
