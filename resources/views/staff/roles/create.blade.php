@extends('layouts.app', ['title' => 'New role'])
@section('content')
    <form method="POST" action="{{ route('roles.store') }}" class="card mx-auto max-w-4xl p-6">@csrf
        <h2 class="mb-5 text-lg font-bold">Custom role</h2>
        @include('staff.roles._form')
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Create role</button><a href="{{ route('roles.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
