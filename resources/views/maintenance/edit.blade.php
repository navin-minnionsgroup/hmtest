@extends('layouts.app', ['title' => 'Edit ticket'])
@section('content')
    <form method="POST" action="{{ route('maintenance.update', $ticket) }}" enctype="multipart/form-data" class="card mx-auto max-w-3xl p-6">@csrf @method('PUT')
        <h2 class="mb-5 text-lg font-bold">{{ $ticket->title }}</h2>
        @include('maintenance._form', ['ticket' => $ticket])
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Save changes</button><a href="{{ route('maintenance.show', $ticket) }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
