@props(['title' => null, 'subtitle' => null])

<section {{ $attributes->merge(['class' => 'rounded-xl border border-gray-100 bg-white p-4 shadow-sm sm:p-6']) }}>
    @if ($title)
        <header class="mb-4">
            <h2 class="text-xl font-semibold text-slate-800">{{ $title }}</h2>
            @if ($subtitle)
                <p class="mt-1 text-sm text-gray-500">{{ $subtitle }}</p>
            @endif
        </header>
    @endif
    {{ $slot }}
</section>
