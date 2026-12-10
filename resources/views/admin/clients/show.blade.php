@extends('layouts.admin')

@section('content')
<div class="max-w-4xl mx-auto px-3 sm:px-5 py-4 space-y-4">
    <!-- Header -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm px-5 py-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.clients') }}"
               class="h-9 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs inline-flex items-center gap-1.5 transition-colors">
                <i class="fas fa-arrow-left text-xs"></i> Back to Clients
            </a>
            <div class="h-9 w-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-black text-sm">
                <i class="fas fa-user"></i>
            </div>
            <div>
                <h1 class="text-base font-black text-slate-900">{{ $client->name }}</h1>
                <p class="text-xs text-slate-500 font-medium">{{ $client->company ?: 'Individual Client' }}</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.clients.edit', $client->id) }}"
               class="h-9 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors">
                <i class="fas fa-edit text-xs"></i> Edit Client
            </a>
            <form action="{{ route('admin.clients.destroy', $client->id) }}" method="POST"
                  onsubmit="return confirm('Are you sure you want to move this client to trash?');">
                @csrf
                @method('DELETE')
                <button type="submit"
                    class="h-9 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 font-bold text-xs inline-flex items-center gap-1.5 transition-colors">
                    <i class="fas fa-trash-alt text-xs"></i> Delete
                </button>
            </form>
        </div>
    </div>

    <!-- Client Info Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Full Name</p>
            <p class="mt-0.5 text-sm font-bold text-slate-900">{{ $client->name }}</p>
        </div>
        <div>
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Company</p>
            <p class="mt-0.5 text-sm font-bold text-slate-900">{{ $client->company ?: 'N/A' }}</p>
        </div>
        <div>
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Email Address</p>
            <p class="mt-0.5 text-sm font-semibold text-slate-700">{{ $client->email ?: 'N/A' }}</p>
        </div>
        <div>
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Phone Number</p>
            <p class="mt-0.5 text-sm font-semibold text-slate-700">{{ $client->phone ?: 'N/A' }}</p>
        </div>
        <div class="sm:col-span-2">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Address</p>
            <p class="mt-0.5 text-sm font-medium text-slate-700 whitespace-pre-line">{{ $client->address ?: 'N/A' }}</p>
        </div>
    </div>

    <!-- Linked Pallets -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-xs font-black uppercase tracking-wider text-slate-700">Linked Pallets ({{ $client->pallets->count() }})</h2>
        </div>
        @if($client->pallets->isNotEmpty())
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase font-bold">
                    <tr>
                        <th class="px-6 py-3">Barcode</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3">Created</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($client->pallets as $pallet)
                        <tr>
                            <td class="px-6 py-3 font-mono font-bold text-slate-800">{{ $pallet->barcode_number }}</td>
                            <td class="px-6 py-3 font-semibold text-slate-600">{{ $pallet->status ?? '-' }}</td>
                            <td class="px-6 py-3 text-slate-500">{{ optional($pallet->created_at)->format('M d, Y') ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="p-8 text-center text-xs text-slate-400 font-semibold">No pallets linked to this client yet.</div>
        @endif
    </div>
</div>
@endsection
