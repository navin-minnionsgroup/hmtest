@extends('layouts.app', ['title' => 'New room type'])
@section('content')
    <form method="POST" action="{{ route('room-types.store') }}" class="card mx-auto max-w-3xl p-6">@csrf
        <h2 class="mb-5 text-lg font-bold">Room category</h2>
        @include('rooms.types._form')
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Create room type</button><a href="{{ route('room-types.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
