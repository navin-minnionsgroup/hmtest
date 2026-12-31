@extends('layouts.app', ['title' => 'Add room'])
@section('content')
    <form method="POST" action="{{ route('rooms.store') }}" class="card mx-auto max-w-3xl p-6">
        @csrf
        <h2 class="mb-5 text-lg font-bold">New physical room</h2>
        @include('rooms._form')
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Create room</button><a href="{{ route('rooms.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
