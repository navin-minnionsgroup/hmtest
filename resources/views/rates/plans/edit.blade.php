@extends('layouts.app', ['title' => 'Edit rate plan'])
@section('content')
    <form method="POST" action="{{ route('rate-plans.update', $plan) }}" class="card mx-auto max-w-3xl p-6">@csrf @method('PUT')
        <h2 class="mb-5 text-lg font-bold">Rate plan</h2>
        @include('rates.plans._form')
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Save changes</button><a href="{{ route('rate-plans.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
