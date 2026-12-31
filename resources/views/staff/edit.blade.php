@extends('layouts.app', ['title' => 'Edit staff'])
@section('content')
    <form method="POST" action="{{ route('staff.update', $user) }}" class="card mx-auto max-w-3xl p-6">@csrf @method('PUT')
        <h2 class="mb-5 text-lg font-bold">{{ $user->name }}</h2>
        @include('staff._form', ['user' => $user])
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Save changes</button><a href="{{ route('staff.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
