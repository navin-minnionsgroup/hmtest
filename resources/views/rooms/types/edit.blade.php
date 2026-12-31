@extends('layouts.app', ['title' => 'Edit room type'])
@section('content')
    <form method="POST" action="{{ route('room-types.update', $roomType) }}" class="card mx-auto max-w-3xl p-6">@csrf @method('PUT')
        <h2 class="mb-5 text-lg font-bold">{{ $roomType->name }}</h2>
        @include('rooms.types._form', ['roomType' => $roomType])
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Save changes</button><a href="{{ route('room-types.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
