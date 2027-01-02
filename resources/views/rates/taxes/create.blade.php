@extends('layouts.app', ['title' => 'New tax rule'])
@section('content')
    <form method="POST" action="{{ route('tax-rules.store') }}" class="card mx-auto max-w-3xl p-6">@csrf
        <h2 class="mb-5 text-lg font-bold">Tax rule</h2>
        @include('rates.taxes._form')
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Create tax rule</button><a href="{{ route('tax-rules.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
