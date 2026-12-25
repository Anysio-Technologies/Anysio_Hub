@props(['action', 'value' => '', 'placeholder' => 'Search name or email', 'statuses' => []])

<form method="GET" action="{{ $action }}" class="mb-4 flex flex-wrap items-end gap-3">
    <div class="w-full sm:w-72">
        <x-form.input-label for="search" value="Search" />
        <x-form.text-input id="search" name="search" :value="$value" :placeholder="$placeholder" class="mt-1" />
    </div>
    @if ($statuses)
        <div class="w-full sm:w-48">
            <x-form.input-label for="status" value="Status" />
            <select id="status" name="status" class="mt-1 h-[38px] w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(request('status', array_key_first($statuses)) == $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    @endif
    {{ $slot }}
    <div class="flex gap-2">
        <x-form.primary-button type="submit">Apply</x-form.primary-button>
        <a href="{{ $action }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50">Reset</a>
    </div>
</form>
