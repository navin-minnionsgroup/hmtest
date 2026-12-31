@extends('layouts.app', ['title' => 'Linen inventory'])
@section('content')
    <div class="mb-4 flex justify-end"><a href="{{ route('housekeeping.index') }}" class="btn btn-secondary">← Housekeeping board</a></div>

    <form method="POST" action="{{ route('housekeeping.linen.store') }}" class="card mb-4 grid gap-3 p-4 sm:grid-cols-5">
        @csrf
        <div class="sm:col-span-2"><label>Item *</label><input name="item_name" required placeholder="Bath towel"></div>
        <div><label>Location</label><input name="location" placeholder="Housekeeping store"></div>
        <div><label>On hand</label><input type="number" name="quantity_on_hand" min="0" required></div>
        <div><label>Par level</label><input type="number" name="par_level" min="0" required></div>
        <button class="btn btn-primary sm:col-span-5">Add linen item</button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Item</th><th class="table-th">Location</th><th class="table-th">On hand</th><th class="table-th">Par</th><th class="table-th">Status</th><th class="table-th text-right">Update counts</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($linen as $row)
                <tr>
                    <td class="table-td font-semibold">{{ $row->item_name }}</td>
                    <td class="table-td">{{ $row->location ?: '—' }}</td>
                    <td class="table-td">{{ $row->quantity_on_hand }}</td>
                    <td class="table-td">{{ $row->par_level }}</td>
                    <td class="table-td"><span class="badge {{ $row->quantity_on_hand >= $row->par_level ? 'bg-teal-100 text-teal-800' : 'bg-red-100 text-red-700' }}">{{ $row->quantity_on_hand >= $row->par_level ? 'At par' : 'Below par' }}</span></td>
                    <td class="table-td text-right">
                        <form method="POST" action="{{ route('housekeeping.linen.update', $row) }}" class="flex items-center justify-end gap-1">@csrf @method('PUT')
                            <input type="number" name="quantity_on_hand" value="{{ $row->quantity_on_hand }}" min="0" class="w-20">
                            <input type="number" name="par_level" value="{{ $row->par_level }}" min="0" class="w-20">
                            <button class="btn btn-primary btn-sm">Save</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="table-td py-8 text-center text-gray-500">No linen tracked yet — add your first item above.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
@endsection
