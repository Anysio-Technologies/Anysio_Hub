<x-guest-layout>
    <h1 class="mb-1 text-2xl font-bold text-slate-900">Check your email</h1>
    <p class="mb-4 text-sm text-gray-600">We sent a link to <span class="font-semibold">{{ auth()->user()->email }}</span>. Click it to verify your email, then you can open your Anysio products.</p>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">A new link was sent to your email.</div>
    @endif

    <div class="mt-6 flex items-center justify-between gap-3">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="underline text-sm text-gray-600 hover:text-gray-900">Log out</button>
        </form>
        <x-form.form method="POST" action="{{ route('verification.send') }}" :autofocus="false">
            <x-form.primary-button loading="loading">Send the link again</x-form.primary-button>
        </x-form.form>
    </div>
</x-guest-layout>
