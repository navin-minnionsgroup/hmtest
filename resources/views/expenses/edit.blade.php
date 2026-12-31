@extends('layouts.app', ['title' => 'Edit expense'])
@section('content')
    <form method="POST" action="{{ route('expenses.update', $expense) }}" enctype="multipart/form-data" class="card mx-auto max-w-3xl p-6">@csrf @method('PUT')
        <h2 class="mb-5 text-lg font-bold">{{ $expense->description }}</h2>
        @include('expenses._form', ['expense' => $expense])
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Save changes</button><a href="{{ route('expenses.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
