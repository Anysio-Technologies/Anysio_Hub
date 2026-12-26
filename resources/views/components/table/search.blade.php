{{-- The search bar of Anysio PMS (x-table.search there), search field only. Put it inside a GET form. --}}
<div x-data="{ loading: false, search: @js((string) request('search', '')) }" class="relative w-full">
    <div class="flex items-center justify-between gap-3 w-full">
        <div class="flex items-center w-full sm:w-[460px]">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400 z-20">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="text" name="search" x-model="search" aria-label="Search"
                    placeholder="{{ $attributes->get('placeholder', 'Search...') }}"
                    @keydown.enter.prevent="loading = true; $el.closest('form').submit();"
                    class="w-full h-10 pl-9 pr-8 text-sm border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-l-xl rounded-r-none shadow-sm focus:z-10 relative">
                <button type="button" x-show="search.length > 0" aria-label="Clear search"
                    @click="search = ''; $el.previousElementSibling.value = ''; loading = true; $nextTick(() => $el.closest('form').submit());"
                    class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-gray-400 hover:text-gray-600 z-20 cursor-pointer" style="display: none;">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            <x-form.primary-button type="button" loading="loading"
                @click="loading = true; const form = $el.closest('form'); $nextTick(() => requestAnimationFrame(() => requestAnimationFrame(() => form.submit())));"
                class="!rounded-l-none !rounded-r-xl shadow-sm focus:z-10 relative h-10 px-5 !py-0 flex items-center justify-center whitespace-nowrap">
                Search
            </x-form.primary-button>
        </div>
    </div>
</div>
