<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full bg-gray-50 font-sans text-gray-900 antialiased" x-data="{ sidebarOpen: false, collapsed: false }">
<div class="flex h-full min-h-screen">

    {{-- Sidebar --}}
    <aside :class="collapsed ? 'w-20' : 'w-64'" class="fixed inset-y-0 left-0 z-40 hidden flex-col bg-teal-900 text-white transition-all md:flex">
        <div class="flex h-16 items-center justify-between px-4">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-bold">
                <span class="grid h-9 w-9 place-items-center rounded-lg bg-white/15 text-lg">H</span>
                <span x-show="!collapsed">Hotel OS</span>
            </a>
            <button @click="collapsed = !collapsed" class="rounded-lg p-1.5 hover:bg-white/10" title="Collapse sidebar">⇤</button>
        </div>
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm">
            @php
                $nav = [
                    ['Dashboard', route('dashboard'), request()->routeIs('dashboard')],
                    ['Reservations', route('reservations.index'), request()->routeIs('reservations.*')],
                    ['Calendar', route('calendar.index'), request()->routeIs('calendar.*')],
                    ['Front Desk', route('frontdesk.index'), request()->routeIs('frontdesk.*')],
                    ['Guests', route('guests.index'), request()->routeIs('guests.*')],
                    ['Housekeeping', route('housekeeping.index'), request()->routeIs('housekeeping.*')],
                    ['Maintenance', route('maintenance.index'), request()->routeIs('maintenance.*')],
                    ['Billing', route('billing.index'), request()->routeIs('billing.*')],
                    ['Invoices', route('invoices.index'), request()->routeIs('invoices.*')],
                    ['Channel Manager', route('channelmanager.index'), request()->routeIs('channelmanager.*')],
                    ['Restaurant POS', route('restaurant.index'), request()->routeIs('restaurant.*')],
                    ['Expenses', route('expenses.index'), request()->routeIs('expenses.*')],
                    ['Reports', route('reports.index'), request()->routeIs('reports.*')],
                    ['Notifications', route('notifications.index'), request()->routeIs('notifications.*')],
                    ['Rates Calendar', route('rates.calendar'), request()->routeIs('rates.calendar')],
                    ['Rate Plans', route('rate-plans.index'), request()->routeIs('rate-plans.*')],
                    ['Tax Rules', route('tax-rules.index'), request()->routeIs('tax-rules.*')],
                    ['Rooms', route('rooms.index'), request()->routeIs('rooms.*')],
                    ['Room Types', route('room-types.index'), request()->routeIs('room-types.*')],
                    ['Properties', route('properties.index'), request()->routeIs('properties.*')],
                    ['Property Setup Wizard', route('wizard.create'), request()->routeIs('wizard.*')],
                    ['Staff', route('staff.index'), request()->routeIs('staff.*')],
                    ['Roles & Permissions', route('roles.index'), request()->routeIs('roles.*')],
                ];
                $future = [];
            @endphp
            @foreach ($nav as [$label, $url, $active])
                <a href="{{ $url }}" class="flex items-center gap-3 rounded-lg px-3 py-2 {{ $active ? 'bg-white text-teal-900 font-semibold' : 'hover:bg-white/10' }}">
                    <span x-show="!collapsed">{{ $label }}</span><span x-show="collapsed">{{ strtoupper(substr($label, 0, 1)) }}</span>
                </a>
            @endforeach
            <p class="px-3 pt-5 text-[11px] font-semibold uppercase tracking-wider text-teal-200/70" x-show="!collapsed">Coming in later phases</p>
            @foreach ($future as $label)
                <span class="flex cursor-not-allowed items-center justify-between rounded-lg px-3 py-2 text-teal-100/50" title="Delivered in a later phase">
                    <span x-show="!collapsed">{{ $label }}</span>
                    <span class="rounded-full bg-white/10 px-2 py-0.5 text-[10px]">Soon</span>
                </span>
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-4 text-xs text-teal-100/80" x-show="!collapsed">
            {{ auth()->user()?->tenant?->name ?? 'SaaS Admin' }}
        </div>
    </aside>

    {{-- Mobile sidebar --}}
    <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-50 md:hidden">
        <div class="absolute inset-0 bg-black/50" @click="sidebarOpen = false"></div>
        <aside class="absolute inset-y-0 left-0 w-64 bg-teal-900 p-4 text-white">
            <button @click="sidebarOpen = false" class="mb-4 rounded-lg bg-white/10 px-3 py-1.5 text-sm">Close</button>
            @foreach ($nav as [$label, $url, $active])
                <a href="{{ $url }}" class="block rounded-lg px-3 py-2 {{ $active ? 'bg-white text-teal-900 font-semibold' : 'hover:bg-white/10' }}">{{ $label }}</a>
            @endforeach
        </aside>
    </div>

    <div class="flex min-h-screen flex-1 flex-col md:pl-64" :class="collapsed ? 'md:pl-20' : 'md:pl-64'">
        {{-- Header --}}
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-gray-200 bg-white px-4 shadow-sm sm:px-6">
            <button @click="sidebarOpen = true" class="btn btn-secondary btn-sm md:hidden">☰</button>
            <div class="min-w-0 flex-1">
                <h1 class="truncate text-base font-bold">{{ $title ?? 'Dashboard' }}</h1>
                <p class="truncate text-xs text-gray-500">{{ now()->format('l, d M Y') }} · {{ auth()->user()?->tenant?->name ?? 'Platform' }}</p>
            </div>
            @if (auth()->user() && ! auth()->user()->is_saas_admin)
                <form method="POST" action="{{ route('properties.switch', auth()->user()->accessibleProperties()->first()?->id ?? 0) }}" id="property-switch-form" class="hidden sm:block">
                    @csrf
                    <select name="property_id" class="w-52" onchange="document.getElementById('property-switch-form').action = '/properties/' + this.value + '/switch'; this.form.submit();">
                        @foreach (auth()->user()->accessibleProperties()->get() as $prop)
                            <option value="{{ $prop->id }}" @selected((int) session('current_property_id') === $prop->id)>{{ $prop->name }} ({{ $prop->code }})</option>
                        @endforeach
                    </select>
                </form>
            @endif
            <div class="relative" x-data="{ open: false }">
                <button @click="open = !open" class="flex items-center gap-2 rounded-full border border-gray-200 py-1 pl-1 pr-3 hover:bg-gray-50">
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-teal-700 text-sm font-bold text-white">{{ strtoupper(substr(auth()->user()?->name ?? 'U', 0, 1)) }}</span>
                    <span class="hidden text-left sm:block">
                        <span class="block text-xs font-semibold leading-tight">{{ auth()->user()?->name }}</span>
                        <span class="block text-[11px] leading-tight text-gray-500">{{ auth()->user()?->email }}</span>
                    </span>
                </button>
                <div x-show="open" x-cloak @click.outside="open = false" class="absolute right-0 z-40 mt-2 w-44 rounded-xl border border-gray-200 bg-white py-1 shadow-lg">
                    @if (auth()->user()?->hasPermission('settings.manage'))
                        <a href="{{ route('wizard.create') }}" class="block px-4 py-2 text-sm hover:bg-gray-50">New property wizard</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="block w-full px-4 py-2 text-left text-sm text-red-600 hover:bg-gray-50">Log out</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6">
            @if (session('status'))
                <div class="mb-5 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <p class="font-semibold">Please fix the following:</p>
                    <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            {{ $slot ?? '' }}
            @yield('content')
        </main>
        <footer class="border-t border-gray-200 bg-white px-6 py-3 text-center text-xs text-gray-400">Hotel OS · Multi-tenant PMS for independent hotels in India</footer>
    </div>
</div>
@livewireScripts
</body>
</html>
