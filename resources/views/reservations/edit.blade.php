@extends('layouts.app', ['title' => 'Edit reservation'])
@section('content')
    <form method="POST" action="{{ route('reservations.update', $reservation) }}" class="card mx-auto max-w-5xl p-6">
        @csrf @method('PUT')
        <h2 class="mb-5 text-lg font-bold">{{ $reservation->reservation_number }} — modify stay</h2>
        @include('reservations._form', ['reservation' => $reservation])
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Save changes</button><a href="{{ route('reservations.show', $reservation) }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
