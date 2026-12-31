@extends('layouts.app', ['title' => 'New property'])
@section('content')
    <form method="POST" action="{{ route('properties.store') }}" class="card mx-auto max-w-4xl p-6">
        @csrf
        <h2 class="mb-1 text-lg font-bold">Property details</h2>
        <p class="mb-5 text-sm text-gray-500">Settings are independent per property. For a full guided setup (rooms, rates, users), use the <a class="font-semibold text-teal-700" href="{{ route('wizard.create') }}">wizard</a> instead.</p>
        @include('properties._form')
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Create property</button><a href="{{ route('properties.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
