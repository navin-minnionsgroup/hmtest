@extends('layouts.guest', ['title' => 'Create account'])
@section('content')
    <h1 class="text-xl font-bold">Create your hotel account</h1>
    <p class="mb-5 mt-1 text-sm text-gray-500">We create a tenant for your company, then take you to the property setup wizard.</p>
    <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
        @csrf
        <div><label for="hotel_company">Hotel company name</label><input id="hotel_company" name="hotel_company" value="{{ old('hotel_company') }}" required></div>
        <div><label for="name">Your name</label><input id="name" name="name" value="{{ old('name') }}" required></div>
        <div><label for="email">Work email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required></div>
        <div><label for="password">Password</label><input id="password" name="password" type="password" required></div>
        <div><label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" required></div>
        <button class="btn btn-primary w-full">Create account &amp; set up property</button>
    </form>
    <p class="mt-4 text-center text-sm text-gray-500">Already registered? <a class="font-semibold text-teal-700" href="{{ route('login') }}">Sign in</a></p>
@endsection
