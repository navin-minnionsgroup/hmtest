@extends('layouts.app', ['title' => 'Expenses'])
@section('content')
    <div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Total in range</p><p class="mt-2 text-3xl font-bold">₹{{ number_format($summary['total'], 0) }}</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Approved</p><p class="mt-2 text-3xl font-bold">₹{{ number_format($summary['approved'], 0) }}</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pending approval</p><p class="mt-2 text-3xl font-bold">{{ $summary['pending_count'] }}</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Top category</p><p class="mt-2 text-lg font-bold">{{ $summary['by_category']->first()['category'] ?? '—' }}</p><p class="text-xs text-gray-400">₹{{ number_format($summary['by_category']->first()['amount'] ?? 0, 0) }} approved</p></div>
    </div>

    <form method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data" class="card mb-4 p-5">
        @csrf
        <h3 class="mb-3 font-bold">Record expense (goes to pending approval)</h3>
        @include('expenses._form')
        <button class="btn btn-primary mt-4">Record expense</button>
    </form>

    <div class="mb-4 grid gap-4 md:grid-cols-2">
        <form method="POST" action="{{ route('expenses.categories.store') }}" class="card flex items-end gap-2 p-4">@csrf
            <div class="flex-1"><label>New category</label><input name="name" required placeholder="e.g. Laundry services"></div>
            <button class="btn btn-secondary btn-sm">Add</button>
        </form>
        <form method="POST" action="{{ route('expenses.vendors.store') }}" class="card grid gap-2 p-4 sm:grid-cols-3">@csrf
            <p class="font-bold sm:col-span-3">New vendor</p>
            <input name="name" required placeholder="Vendor name">
            <input name="phone" placeholder="Phone">
            <input name="gstin" placeholder="GSTIN">
            <input name="contact_person" placeholder="Contact person" class="sm:col-span-2">
            <button class="btn btn-secondary btn-sm">Add vendor</button>
        </form>
    </div>

    <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
        <label class="text-xs">From</label><input type="date" name="from" value="{{ $from }}" class="max-w-[160px]">
        <label class="text-xs">To</label><input type="date" name="to" value="{{ $to }}" class="max-w-[160px]">
        <select name="status" class="max-w-[180px]"><option value="">All statuses</option>@foreach (['pending', 'approved', 'rejected'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select>
        <select name="category_id" class="max-w-[200px]"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach</select>
        <button class="btn btn-secondary">Filter</button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Date / description</th><th class="table-th">Category</th><th class="table-th">Vendor</th><th class="table-th">Amount</th><th class="table-th">Tax</th><th class="table-th">Total</th><th class="table-th">Approval</th><th class="table-th text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($expenses as $expense)
                <tr>
                    <td class="table-td">{{ $expense->expense_date->format('d M Y') }}<span class="block font-medium">{{ $expense->description }}</span><span class="block text-xs text-gray-400">{{ $expense->payment_method }} · {{ $expense->reference_number }}</span></td>
                    <td class="table-td">{{ $expense->category?->name }}</td>
                    <td class="table-td">{{ $expense->vendor?->name ?? $expense->vendor_name }}</td>
                    <td class="table-td">₹{{ number_format((float) $expense->amount, 2) }}</td>
                    <td class="table-td">₹{{ number_format((float) $expense->tax_amount, 2) }}</td>
                    <td class="table-td font-semibold">₹{{ number_format($expense->total_with_tax, 2) }}</td>
                    <td class="table-td"><span class="badge {{ $expense->approval_status === 'approved' ? 'bg-teal-100 text-teal-800' : ($expense->approval_status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">{{ $expense->approval_status }}</span>
                        @if ($expense->approved_by)<span class="block text-xs text-gray-400">by {{ $expense->approver?->name }} {{ $expense->approved_at?->format('d M') }}</span>@endif</td>
                    <td class="table-td whitespace-nowrap text-right">
                        @if ($expense->approval_status === 'pending')
                            <a href="{{ route('expenses.edit', $expense) }}" class="btn btn-secondary btn-sm">Edit</a>
                            @if (auth()->user()->hasPermission('expenses.approve'))
                                <form method="POST" action="{{ route('expenses.approve', $expense) }}" class="inline">@csrf<button class="btn btn-primary btn-sm">Approve</button></form>
                                <form method="POST" action="{{ route('expenses.reject', $expense) }}" class="inline" onsubmit="return confirm('Reject this expense?')">@csrf<button class="btn btn-danger btn-sm">Reject</button></form>
                            @endif
                        @endif
                        <form method="POST" action="{{ route('expenses.destroy', $expense) }}" class="inline" onsubmit="return confirm('Delete this expense?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="table-td py-8 text-center text-gray-500">No expenses in this range.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $expenses->links() }}</div>
    </div>
@endsection
