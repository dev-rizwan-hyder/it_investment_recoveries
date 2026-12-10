@extends('layouts.admin')

@section('content')
<div class="max-w-3xl mx-auto px-3 sm:px-5 py-4 space-y-4">
    <!-- Header -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm px-5 py-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.clients') }}"
               class="h-9 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs inline-flex items-center gap-1.5 transition-colors">
                <i class="fas fa-arrow-left text-xs"></i> Back to Clients
            </a>
            <div class="h-9 w-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-black text-sm">
                <i class="fas fa-user-edit"></i>
            </div>
            <div>
                <h1 class="text-base font-black text-slate-900">Edit Client</h1>
                <p class="text-xs text-slate-500 font-medium">{{ $client->name }}</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.clients.show', $client->id) }}"
               class="h-9 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs inline-flex items-center gap-1.5 transition-colors">
                <i class="fas fa-eye text-xs"></i> View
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

    @if($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-xs font-semibold space-y-1">
            <p class="font-black uppercase tracking-wider text-[11px] text-rose-700">Please fix the following errors:</p>
            @foreach($errors->all() as $err)
                <div>&bull; {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <!-- Edit Form -->
    <form action="{{ route('admin.clients.update', $client->id) }}" method="POST"
          class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1">
                <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-600">
                    Full Name <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="name" name="name" required value="{{ old('name', $client->name) }}"
                    placeholder="Enter client full name"
                    class="w-full rounded-xl border {{ $errors->has('name') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-200 bg-slate-50 focus:bg-white' }} px-3.5 py-2.5 text-sm font-semibold text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                @error('name')
                    <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1">
                <label for="company" class="block text-xs font-bold uppercase tracking-wider text-slate-600">
                    Company Name
                </label>
                <input type="text" id="company" name="company" value="{{ old('company', $client->company) }}"
                    placeholder="Enter company name (optional)"
                    class="w-full rounded-xl border {{ $errors->has('company') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-200 bg-slate-50 focus:bg-white' }} px-3.5 py-2.5 text-sm font-semibold text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                @error('company')
                    <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1">
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-600">
                    Email Address <span class="text-[10px] font-semibold text-slate-400 normal-case">(Must be unique)</span>
                </label>
                <input type="email" id="email" name="email" value="{{ old('email', $client->email) }}"
                    placeholder="client@example.com"
                    class="w-full rounded-xl border {{ $errors->has('email') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-200 bg-slate-50 focus:bg-white' }} px-3.5 py-2.5 text-sm font-semibold text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                @error('email')
                    <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1">
                <label for="phone" class="block text-xs font-bold uppercase tracking-wider text-slate-600">
                    Phone Number <span class="text-[10px] font-semibold text-slate-400 normal-case">(Must be unique)</span>
                </label>
                <input type="text" id="phone" name="phone" value="{{ old('phone', $client->phone) }}"
                    placeholder="e.g. (303) 555-0199"
                    class="w-full rounded-xl border {{ $errors->has('phone') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-200 bg-slate-50 focus:bg-white' }} px-3.5 py-2.5 text-sm font-semibold text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                @error('phone')
                    <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="space-y-1">
            <label for="address" class="block text-xs font-bold uppercase tracking-wider text-slate-600">
                Street Address
            </label>
            <textarea id="address" name="address" rows="3" placeholder="Enter client address..."
                class="w-full rounded-xl border {{ $errors->has('address') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-200 bg-slate-50 focus:bg-white' }} px-3.5 py-2.5 text-sm font-medium text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">{{ old('address', $client->address) }}</textarea>
            @error('address')
                <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('admin.clients') }}"
               class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-black uppercase tracking-wider transition-colors">
                Cancel
            </a>
            <button type="submit"
                class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider shadow-md transition-all">
                <i class="fas fa-save mr-1.5"></i> Update Client
            </button>
        </div>
    </form>
</div>
@endsection
