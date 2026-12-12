{{-- Only shown to apps that are not Anysio products; Anysio products skip this screen. --}}
<x-guest-layout>
    <h1 class="mb-1 text-2xl font-bold text-slate-900">Allow access?</h1>
    <p class="mb-4 text-sm text-gray-600"><span class="font-semibold">{{ $client->name }}</span> wants to use your Anysio account.</p>

    @if (count($scopes) > 0)
        <ul class="mb-6 list-disc ps-5 text-sm text-gray-700">
            @foreach ($scopes as $scope)
                <li>{{ $scope->description }}</li>
            @endforeach
        </ul>
    @endif

    <div class="flex justify-end gap-3">
        <form method="POST" action="{{ route('passport.authorizations.deny') }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="state" value="">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <x-form.secondary-button type="submit">Cancel</x-form.secondary-button>
        </form>
        <form method="POST" action="{{ route('passport.authorizations.approve') }}">
            @csrf
            <input type="hidden" name="state" value="">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <x-form.primary-button type="submit">Allow</x-form.primary-button>
        </form>
    </div>
</x-guest-layout>
