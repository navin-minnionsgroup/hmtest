@extends('layouts.app', ['title' => 'Edit property'])
@section('content')
    <form method="POST" action="{{ route('properties.update', $property) }}" class="card mx-auto max-w-4xl p-6">
        @csrf @method('PUT')
        <h2 class="mb-5 text-lg font-bold">{{ $property->name }}</h2>
        @include('properties._form', ['property' => $property])
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Save changes</button><a href="{{ route('properties.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
