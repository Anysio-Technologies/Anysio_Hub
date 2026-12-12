@php
    $links = [
        ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'My products'],
        ['route' => 'billing.index', 'match' => 'billing.*', 'label' => 'Billing'],
        ['route' => 'organisation.edit', 'match' => 'organisation.*', 'label' => 'Company'],
        ['route' => 'account.edit', 'match' => 'account.*', 'label' => 'Account'],
    ];
    $adminLinks = [
        ['route' => 'admin.users.index', 'match' => 'admin.users.*', 'label' => 'Users'],
        ['route' => 'admin.subscriptions.index', 'match' => 'admin.subscriptions.*', 'label' => 'Subscriptions'],
        ['route' => 'admin.payments.index', 'match' => 'admin.payments.*', 'label' => 'Payments'],
        ['route' => 'admin.products.index', 'match' => ['admin.products.*', 'admin.plans.*'], 'label' => 'Products & plans'],
    ];
    $isAdmin = Auth::user()->is_platform_admin;
@endphp
<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <div class="max-w-page mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <a href="{{ route('dashboard') }}" class="shrink-0 flex items-center gap-2">
                    <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                    <span class="hidden sm:block text-sm font-bold uppercase tracking-wider text-slate-900">Anysio</span>
                </a>

                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    @foreach ($links as $link)
                        <x-nav-link :href="route($link['route'])" :active="request()->routeIs($link['match'])">{{ $link['label'] }}</x-nav-link>
                    @endforeach
                    @if ($isAdmin)
                        <div class="hidden sm:flex sm:items-center">
                            <x-dropdown align="left" width="48">
                                <x-slot name="trigger">
                                    <button @class(['inline-flex items-center px-1 pt-1 h-16 border-b-2 text-sm font-medium leading-5 focus:outline-none transition',
                                        'border-indigo-400 text-gray-900' => request()->routeIs('admin.*'),
                                        'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' => !request()->routeIs('admin.*')])>
                                        Admin
                                        <svg class="ms-1 h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                                    </button>
                                </x-slot>
                                <x-slot name="content">
                                    @foreach ($adminLinks as $link)
                                        <x-dropdown-link :href="route($link['route'])">{{ $link['label'] }}</x-dropdown-link>
                                    @endforeach
                                </x-slot>
                            </x-dropdown>
                        </div>
                    @endif
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition">
                            <div>{{ Auth::user()->name }}</div>
                            <svg class="ms-1 h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                        </button>
                    </x-slot>
                    <x-slot name="content">
                        <x-dropdown-link :href="route('account.edit')">Account</x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Log out</x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none transition" aria-label="Open menu">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            @foreach (array_merge($links, $isAdmin ? $adminLinks : []) as $link)
                <x-responsive-nav-link :href="route($link['route'])" :active="request()->routeIs($link['match'])">{{ $link['label'] }}</x-responsive-nav-link>
            @endforeach
        </div>
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>
            <div class="mt-3 space-y-1">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Log out</x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
