@extends('layouts.app', ['title' => 'Edit guest'])
@section('content')
    <form method="POST" action="{{ route('guests.update', $guest) }}" class="card mx-auto max-w-3xl p-6">@csrf @method('PUT')
        <h2 class="mb-5 text-lg font-bold">{{ $guest->full_name }}</h2>
        @include('guests._form', ['guest' => $guest])
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Save changes</button><a href="{{ route('guests.show', $guest) }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
