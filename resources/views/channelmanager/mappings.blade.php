@extends('layouts.app', ['title' => 'AiOSELL mappings'])
@section('content')
    <div class="mb-4 flex items-center gap-2">
        <p class="flex-1 text-sm text-gray-500">Map internal IDs to AiOSELL IDs. Names are never used as identifiers (§20). Save each row, then sync inventory/rates.</p>
        <a href="{{ route('channelmanager.index') }}" class="btn btn-secondary">← Channel Manager</a>
    </div>

    <div class="card mb-4 overflow-hidden">
        <div class="border-b border-gray-100 px-5 py-3 font-bold">Room types</div>
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Internal room type</th><th class="table-th">AiOSELL room type ID</th><th class="table-th">Status</th><th class="table-th text-right">Save</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @foreach ($roomTypes as $type)
                @php $mapping = $mappings->get('room_type_'.$type->id); @endphp
                <tr><td class="table-td">{{ $type->name }} <span class="text-gray-400">({{ $type->code }})</span></td>
                    <td class="table-td"><form method="POST" action="{{ route('channelmanager.mappings.save') }}" class="flex items-center justify-end gap-2">@csrf
                        <input type="hidden" name="entity_type" value="room_type"><input type="hidden" name="internal_id" value="{{ $type->id }}">
                        <input name="external_id" value="{{ $mapping?->external_id }}" placeholder="e.g. 81726354" class="w-52"></td>
                    <td class="table-td"><span class="badge {{ $mapping?->status === 'mapped' ? 'bg-teal-100 text-teal-800' : 'bg-amber-100 text-amber-800' }}">{{ $mapping?->status ?? 'unmapped' }}</span></td>
                    <td class="table-td text-right"><button class="btn btn-primary btn-sm">Save</button></form></td></tr>
            @endforeach
            </tbody>
        </table></div>
    </div>

    <div class="card overflow-hidden">
        <div class="border-b border-gray-100 px-5 py-3 font-bold">Rate plans</div>
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Internal rate plan</th><th class="table-th">AiOSELL rate plan ID</th><th class="table-th">Status</th><th class="table-th text-right">Save</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($ratePlans as $plan)
                @php $mapping = $mappings->get('rate_plan_'.$plan->id); @endphp
                <tr><td class="table-td">{{ $plan->name }} <span class="text-gray-400">({{ $plan->code }})</span></td>
                    <td class="table-td"><form method="POST" action="{{ route('channelmanager.mappings.save') }}" class="flex items-center justify-end gap-2">@csrf
                        <input type="hidden" name="entity_type" value="rate_plan"><input type="hidden" name="internal_id" value="{{ $plan->id }}">
                        <input name="external_id" value="{{ $mapping?->external_id }}" placeholder="e.g. 991827" class="w-52"></td>
                    <td class="table-td"><span class="badge {{ $mapping?->status === 'mapped' ? 'bg-teal-100 text-teal-800' : 'bg-amber-100 text-amber-800' }}">{{ $mapping?->status ?? 'unmapped' }}</span></td>
                    <td class="table-td text-right"><button class="btn btn-primary btn-sm">Save</button></form></td></tr>
            @empty
                <tr><td colspan="4" class="table-td text-gray-500">No rate plans yet (created by the property wizard).</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
@endsection
