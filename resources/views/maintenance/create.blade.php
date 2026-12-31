@extends('layouts.app', ['title' => 'New maintenance ticket'])
@section('content')
    <form method="POST" action="{{ route('maintenance.store') }}" enctype="multipart/form-data" class="card mx-auto max-w-3xl p-6">@csrf
        <h2 class="mb-5 text-lg font-bold">Report maintenance issue</h2>
        @include('maintenance._form')
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Create ticket</button><a href="{{ route('maintenance.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
