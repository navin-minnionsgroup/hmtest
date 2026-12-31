<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Sign in' }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-teal-950 p-4 font-sans">
    <div class="w-full max-w-md">
        <div class="mb-6 text-center text-white">
            <p class="text-3xl font-bold">Hotel OS</p>
            <p class="mt-1 text-sm text-teal-200">Property management for independent hotels</p>
        </div>
        <div class="card p-6 shadow-xl">
            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            {{ $slot ?? '' }}
            @yield('content')
        </div>
    </div>
</body>
</html>
