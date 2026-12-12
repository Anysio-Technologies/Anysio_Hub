<x-app-layout>
    <x-ui.page-header :title="$isAdmin ? 'Anysio products' : 'My products'"
        subtitle="Choose which product to open." />

    @if ($openInvoices > 0)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            <span>You have {{ $openInvoices }} unpaid {{ Str::plural('invoice', $openInvoices) }}.</span>
            <a href="{{ route('billing.index') }}" class="font-semibold text-amber-900 underline">Go to billing</a>
        </div>
    @endif

    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($products as $product)
            @php $subscription = $subscriptions->get($product->id); @endphp
            <article class="flex flex-col rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="text-xl font-semibold text-slate-800">{{ $product->name }}</h2>
                    @if ($subscription)
                        <x-ui.badge :status="$subscription->grantsAccess() ? 'active' : $subscription->status" />
                    @elseif (! $product->isLive())
                        <x-ui.badge :status="$product->status" />
                    @endif
                </div>
                <p class="mt-2 flex-1 text-sm text-gray-600">{{ $product->tagline ?? $product->description }}</p>

                @if ($subscription)
                    <dl class="mt-4 grid grid-cols-2 gap-2 text-xs text-gray-500">
                        <div><dt class="uppercase">Plan</dt><dd class="text-sm text-gray-900">{{ $subscription->plan?->name ?? '-' }}</dd></div>
                        <div><dt class="uppercase">Paid until</dt><dd class="text-sm text-gray-900">{{ $subscription->end_date?->format('d/m/Y') ?? 'No end date' }}</dd></div>
                    </dl>
                @endif

                <div class="mt-6">
                    @if ($product->isLive() && $product->launchUrl())
                        <a href="{{ $product->launchUrl() }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700">Open {{ $product->name }}</a>
                    @elseif ($product->isLive())
                        <span class="text-sm text-gray-400">No address set yet. Add it in Admin, Products.</span>
                    @else
                        <span class="text-sm text-gray-400">{{ $product->status === 'hidden' ? 'Hidden from customers' : 'Coming soon' }}</span>
                    @endif
                </div>
            </article>
        @empty
            <p class="text-sm text-gray-500">Your account has no products yet. Ask the company that invited you to send the invitation again, or register for a product.</p>
        @endforelse
    </div>
</x-app-layout>
