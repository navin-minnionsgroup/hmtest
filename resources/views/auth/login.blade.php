@extends('layouts.guest', ['title' => 'Sign in'])
@section('content')
    <h1 class="text-xl font-bold">Sign in</h1>
    <p class="mb-5 mt-1 text-sm text-gray-500">Use your hotel account credentials.</p>
    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf
        <div><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
        <div><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
        <label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-700"><input type="checkbox" name="remember" value="1" class="w-auto"> Remember me</label>
        <button class="btn btn-primary w-full">Sign in</button>
    </form>
    <p class="mt-4 text-center text-sm text-gray-500">New hotel? <a class="font-semibold text-teal-700" href="{{ route('register') }}">Create your tenant account</a></p>
    <div class="mt-5 rounded-lg bg-gray-50 p-3 text-xs leading-relaxed text-gray-500">
        Demo (after seeding): <strong>owner@sunshine.test / password</strong> · SaaS admin: <strong>admin@hotel-os.test / password</strong>
    </div>
@endsection
