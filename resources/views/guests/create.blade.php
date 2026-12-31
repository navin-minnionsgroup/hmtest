@extends('layouts.app', ['title' => 'Add guest'])
@section('content')
    <form method="POST" action="{{ route('guests.store') }}" class="card mx-auto max-w-3xl p-6">@csrf
        <h2 class="mb-5 text-lg font-bold">New guest / corporate / agent</h2>
        @include('guests._form')
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Create profile</button><a href="{{ route('guests.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
