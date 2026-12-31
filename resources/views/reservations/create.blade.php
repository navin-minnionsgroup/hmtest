@extends('layouts.app', ['title' => 'New reservation'])
@section('content')
    <form method="POST" action="{{ route('reservations.store') }}" class="card mx-auto max-w-5xl p-6">
        @csrf
        <h2 class="mb-5 text-lg font-bold">New reservation</h2>
        @include('reservations._form')
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Create reservation</button><a href="{{ route('reservations.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
