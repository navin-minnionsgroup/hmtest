@extends('layouts.app', ['title' => 'Add staff'])
@section('content')
    <form method="POST" action="{{ route('staff.store') }}" class="card mx-auto max-w-3xl p-6">@csrf
        <h2 class="mb-5 text-lg font-bold">New employee</h2>
        @include('staff._form')
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Create employee</button><a href="{{ route('staff.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
