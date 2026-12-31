@extends('layouts.app', ['title' => 'Edit room'])
@section('content')
    <form method="POST" action="{{ route('rooms.update', $room) }}" class="card mx-auto max-w-3xl p-6">
        @csrf @method('PUT')
        <h2 class="mb-5 text-lg font-bold">Room {{ $room->room_number }}</h2>
        @include('rooms._form', ['room' => $room])
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Save changes</button><a href="{{ route('rooms.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
