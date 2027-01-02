@extends('layouts.app', ['title' => 'New rate plan'])
@section('content')
    <form method="POST" action="{{ route('rate-plans.store') }}" class="card mx-auto max-w-3xl p-6">@csrf
        <h2 class="mb-5 text-lg font-bold">Rate plan</h2>
        @include('rates.plans._form')
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Create rate plan</button><a href="{{ route('rate-plans.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
