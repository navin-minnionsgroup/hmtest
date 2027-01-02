@extends('layouts.app', ['title' => 'Edit tax rule'])
@section('content')
    <form method="POST" action="{{ route('tax-rules.update', $taxRule) }}" class="card mx-auto max-w-3xl p-6">@csrf @method('PUT')
        <h2 class="mb-5 text-lg font-bold">Tax rule</h2>
        @include('rates.taxes._form')
        <div class="mt-6 flex gap-2"><button class="btn btn-primary">Save changes</button><a href="{{ route('tax-rules.index') }}" class="btn btn-secondary">Cancel</a></div>
    </form>
@endsection
