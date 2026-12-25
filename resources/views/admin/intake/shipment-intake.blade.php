@extends('layouts.admin')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .shipment-client-select-wrap .select2-container {
        width: 100% !important;
    }
    .shipment-client-select-wrap .select2-container--default .select2-selection--single {
        height: 46px !important;
        background-color: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 0.75rem !important;
        display: flex !important;
        align-items: center !important;
        padding: 0 36px 0 14px !important;
        font-size: 0.875rem !important;
        font-weight: 600 !important;
        color: #334155 !important;
        transition: all 0.15s ease !important;
    }
    .shipment-client-select-wrap .select2-container--default.select2-container--open .select2-selection--single,
    .shipment-client-select-wrap .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #60a5fa !important;
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.08) !important;
    }
    .shipment-client-select-wrap .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #334155 !important;
        line-height: 44px !important;
        padding-left: 0 !important;
    }
    .shipment-client-select-wrap .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 44px !important;
        right: 10px !important;
    }
    .shipment-client-select-wrap .select2-container--default .select2-selection--single .select2-selection__clear {
        margin-right: 10px !important;
        font-size: 16px !important;
        color: #94a3b8 !important;
    }
    .select2-dropdown {
        border: 1px solid #cbd5e1 !important;
        border-radius: 0.75rem !important;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.12) !important;
        overflow: hidden !important;
        z-index: 60 !important;
    }
    .select2-search--dropdown .select2-search__field {
        border: 1px solid #cbd5e1 !important;
        border-radius: 0.5rem !important;
        padding: 7px 10px !important;
        font-size: 0.875rem !important;
        outline: none !important;
    }
    .select2-search--dropdown .select2-search__field:focus {
        border-color: #3b82f6 !important;
    }
    .select2-results__option {
        font-size: 0.875rem !important;
        font-weight: 600 !important;
        padding: 8px 14px !important;
        color: #334155 !important;
    }
    .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
        background-color: #2563eb !important;
        color: #ffffff !important;
    }
</style>
<div class="w-full p-4 md:p-6 bg-slate-50 min-h-screen">

    {{-- ═══════════════════════════════════════════════════════════
         PAGE HEADER
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
        <div>
            <h2 class="text-2xl font-black text-slate-800 tracking-tight flex items-center gap-3">
                <span class="w-9 h-9 bg-blue-600 rounded-xl flex items-center justify-center shadow-lg shadow-blue-200">
                    <i class="fas fa-shipping-fast text-white text-sm"></i>
                </span>
                Shipment Intake
            </h2>
            <p class="text-slate-400 text-sm mt-1 ml-12">Record inbound pallet shipments from vendors or universal waste</p>
        </div>
        <a href="{{ route('admin.downstream-vendor.index') }}"
            class="inline-flex items-center gap-2 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 px-5 py-2.5 rounded-xl font-bold text-sm transition-all shadow-sm">
            <i class="fas fa-truck text-blue-500"></i> View Downstream Vendor
        </a>
    </div>

    {{-- Alert --}}
    <div id="formAlert" class="hidden mb-5"></div>

    {{-- ═══════════════════════════════════════════════════════════
         FORM
    ═══════════════════════════════════════════════════════════════ --}}
    <form id="shipmentIntakeForm" enctype="multipart/form-data" class="space-y-5" novalidate>
        @csrf

        {{-- ═══════════════════════════════════════════════════════
             REPEATABLE ITEMS (barcode entry + pallet details)
        ═════════════════════════════════════════════════════════ --}}
        <div id="itemsList" class="space-y-5"></div>

        <div>
            <button type="button" id="addItemBtn"
                class="w-full bg-blue-50 hover:bg-blue-100 border-2 border-dashed border-blue-200 hover:border-blue-400 text-blue-700 px-6 py-4 rounded-2xl font-black text-sm transition-all flex items-center justify-center gap-2">
                <i class="fas fa-plus-circle"></i> Add another item to this vendor
            </button>
        </div>

        {{-- ─────────────────────────────────────────────────────
             SECTION D: DOWNSTREAM VENDOR
        ───────────────────────────────────────────────────────── --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white">
                <span class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center shrink-0 shadow shadow-blue-200">
                    <i class="fas fa-truck text-white text-sm"></i>
                </span>
                <div>
                    <h3 class="text-[15px] font-black text-slate-800">Downstream Vendor</h3>
                    <p class="text-[11px] text-slate-400 font-medium">Select who is sending this shipment</p>
                </div>
            </div>

            <div class="p-6 md:p-8">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    {{-- Intake Date --}}
                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">
                            <i class="fas fa-calendar-alt text-blue-400 mr-1"></i> Intake Date / Entry Date *
                        </label>
                        <input type="date" id="intakeDate" name="intake_date"
                            value="{{ date('Y-m-d') }}"
                            class="w-full border border-slate-200 rounded-xl px-4 py-3 bg-white text-sm font-semibold text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none transition-all">
                    </div>

                    {{-- Job # --}}
                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">
                            <i class="fas fa-hashtag text-blue-400 mr-1"></i> Job #
                        </label>
                        <div class="flex gap-2">
                            <input type="text" id="jobNo" name="job_no"
                                placeholder="e.g., 583921"
                                class="flex-1 border border-slate-200 rounded-xl px-4 py-3 bg-white text-sm font-semibold text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none transition-all">
                            <button type="button" id="generateJobNoBtn"
                                class="shrink-0 bg-blue-50 hover:bg-blue-600 hover:text-white border border-blue-200 text-blue-700 px-4 py-3 rounded-xl font-bold text-xs whitespace-nowrap transition-all flex items-center gap-1.5 shadow-sm">
                                <i class="fas fa-bolt"></i> Generate Job #
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Select Client --}}
                <div class="mb-5">
                    <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">
                        Select Client/Vendor *
                    </label>
                    <div class="flex gap-3">
                        <div class="relative flex-1 shipment-client-select-wrap">
                            <select id="clientSelect" name="client_id"
                                class="w-full px-4 py-3 pr-10 border border-slate-200 rounded-xl bg-white text-sm font-semibold text-slate-700 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none appearance-none transition-all">
                                <option value="">-- Select Client --</option>
                                @foreach ($clients as $client)
                                    <option value="{{ $client->id }}"
                                        data-name="{{ $client->name }}"
                                        data-email="{{ $client->email }}"
                                        data-phone="{{ $client->phone }}"
                                        data-company="{{ $client->company }}"
                                        data-address="{{ $client->address }}">
                                        {{ $client->name }}{{ $client->company ? ' — ' . $client->company : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" id="toggleNewClientBtn"
                            class="shrink-0 bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 px-4 py-3 rounded-xl font-bold text-sm whitespace-nowrap transition-all">
                            + New Client
                        </button>
                    </div>

                    {{-- Selected client card --}}
                    <div id="selectedClientDisplay" class="hidden mt-3 p-4 bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-100 rounded-xl">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center shadow-md shadow-blue-200 shrink-0">
                                    <i class="fas fa-user text-white text-sm"></i>
                                </div>
                                <div>
                                    <p id="selectedClientName" class="text-sm font-black text-slate-800">—</p>
                                    <p id="selectedClientMeta" class="text-[11px] text-slate-500 font-semibold">—</p>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1 bg-blue-600 text-white text-[10px] font-black px-2.5 py-1 rounded-full">
                                <i class="fas fa-check text-[8px]"></i> Selected
                            </span>
                        </div>
                    </div>
                </div>

                {{-- New Client inline form --}}
                <div id="newClientFormSection" class="hidden bg-slate-50 border border-slate-200 rounded-2xl p-5 md:p-6 space-y-4">
                    <div class="flex items-center justify-between mb-1">
                        <h4 class="text-xs font-black text-slate-600 uppercase tracking-widest flex items-center gap-2">
                            <i class="fas fa-plus-circle text-blue-500"></i> Create New Client
                        </h4>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <input type="text" id="newClientName" placeholder="Full Name *"
                            class="col-span-full border border-slate-200 rounded-xl px-4 py-3 text-sm bg-white focus:ring-4 focus:ring-blue-500/10 focus:border-blue-400 outline-none transition-all">
                        <input type="email" id="newClientEmail" placeholder="Email Address"
                            class="border border-slate-200 rounded-xl px-4 py-3 text-sm bg-white focus:ring-4 focus:ring-blue-500/10 focus:border-blue-400 outline-none transition-all">
                        <input type="text" id="newClientPhone" placeholder="Phone Number"
                            class="border border-slate-200 rounded-xl px-4 py-3 text-sm bg-white focus:ring-4 focus:ring-blue-500/10 focus:border-blue-400 outline-none transition-all">
                        <input type="text" id="newClientCompany" placeholder="Company (Optional)"
                            class="col-span-full border border-slate-200 rounded-xl px-4 py-3 text-sm bg-white focus:ring-4 focus:ring-blue-500/10 focus:border-blue-400 outline-none transition-all">
                        <textarea id="newClientAddress" placeholder="Address (Optional)" rows="2"
                            class="col-span-full border border-slate-200 rounded-xl px-4 py-3 text-sm bg-white focus:ring-4 focus:ring-blue-500/10 focus:border-blue-400 outline-none resize-none transition-all"></textarea>
                    </div>
                    <div class="flex gap-3 pt-1">
                        <button type="button" id="createClientBtn"
                            class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl text-sm shadow-lg shadow-blue-200 transition-all">
                            <i class="fas fa-check-circle mr-2"></i> Create & Select Client
                        </button>
                        <button type="button" id="cancelNewClientBtn"
                            class="flex-1 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold py-3 rounded-xl text-sm transition-all">
                            Cancel
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ─────────────────────────────────────────────────────
             SUBMIT BAR
        ───────────────────────────────────────────────────────── --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 px-6 py-4 flex flex-col sm:flex-row gap-3 items-center justify-between">
            <p class="text-xs text-slate-400 font-medium flex items-center gap-2">
                <i class="fas fa-info-circle text-slate-300"></i> Fields marked * are required before saving.
            </p>
            <div class="flex gap-3 w-full sm:w-auto">
                <button type="button" id="resetFormBtn"
                    class="flex-1 sm:flex-none bg-slate-100 hover:bg-slate-200 text-slate-700 px-6 py-3 rounded-xl font-bold text-sm transition-all">
                    <i class="fas fa-undo mr-2"></i> Reset
                </button>
                <button type="button" id="saveShipmentBtn"
                    class="flex-1 sm:flex-none bg-blue-600 hover:bg-blue-700 active:scale-95 text-white px-8 py-3 rounded-xl font-bold text-sm shadow-lg shadow-blue-200 transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-save"></i> Save Shipment Intake
                </button>
            </div>
        </div>

    </form>
</div>

{{-- ═══════════════════════════════════════════════════════════════
     ITEM TEMPLATE (barcode entry + pallet details)
     Tokens: __I__ = 0-based id suffix, __N__ = 1-based display number
═══════════════════════════════════════════════════════════════ --}}
<template id="itemTpl">
    <div class="itemBlock space-y-5" data-idx="__I__">
        {{-- ─────────────────────────────────────────────────────
             SECTION A: PALLET BARCODE ENTRY
        ───────────────────────────────────────────────────────── --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white">
                <span class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center shrink-0 shadow shadow-blue-200">
                    <i class="fas fa-barcode text-white text-sm"></i>
                </span>
                <div class="flex-1">
                    <h3 class="text-[15px] font-black text-slate-800">Pallet Barcode Entry</h3>
                    <p class="text-[11px] text-slate-400 font-medium">Link or generate a barcode for this shipment</p>
                </div>
                <button type="button" class="removeItemBtn hidden shrink-0 bg-red-50 hover:bg-red-600 text-red-600 hover:text-white border border-red-200 px-3 py-2 rounded-xl font-bold text-xs transition-all">
                    <i class="fas fa-trash mr-1"></i> Remove
                </button>
            </div>

            <div class="p-6 md:p-8">
                {{-- Toggle --}}
                <label class="inline-flex items-center gap-3 cursor-pointer mb-6 group">
                    <div class="relative">
                        <input type="checkbox" id="hasExistingUwPallet-__I__" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 rounded-full peer peer-checked:bg-blue-600 transition-colors duration-200"></div>
                        <div class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow transition-transform duration-200 peer-checked:translate-x-5"></div>
                    </div>
                    <span class="text-sm font-semibold text-slate-700 group-hover:text-slate-900 transition-colors">
                        Pallet has existing universal waste entry
                    </span>
                </label>

                {{-- ══ NEW BARCODE (default) ══ --}}
                <div id="newBarcodeSection-__I__">
                    <div class="flex items-start gap-3 bg-blue-50 border border-blue-100 rounded-xl px-5 py-4 mb-6">
                        <i class="fas fa-info-circle text-blue-400 mt-0.5 shrink-0"></i>
                        <p class="text-[13px] text-blue-700 font-medium leading-relaxed">
                            This pallet doesn't have a barcode. We'll generate one for you automatically.
                            Click <strong>Regenerate</strong> to get a new one.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
                        <div class="space-y-4">
                            <button type="button" id="regenerateBarcodeBtn-__I__"
                                class="inline-flex items-center gap-2 bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 px-5 py-2.5 rounded-xl font-bold text-sm transition-all">
                                <i class="fas fa-redo-alt text-blue-500"></i> Regenerate New Barcode
                            </button>

                            <div id="activeBarcodeSection-__I__" class="hidden">
                                <div class="inline-flex items-center gap-2 bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-2.5 rounded-xl font-bold text-sm">
                                    <i class="fas fa-check-circle text-emerald-500"></i>
                                    <span id="activeBarcodeLabel-__I__" class="font-mono tracking-wider">—</span>
                                    <span class="text-[11px] font-semibold text-emerald-400 ml-1">active</span>
                                </div>
                            </div>
                        </div>

                        <div id="generatedBarcodeDisplay-__I__" class="hidden">
                            <div class="border border-slate-200 rounded-2xl p-5 bg-slate-50 flex flex-col items-center gap-3">
                                <p id="generatedBarcodeNumber-__I__" class="text-base font-black text-slate-800 tracking-wider font-mono">—</p>
                                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm w-full text-center">
                                    <img id="generatedBarcodeImage-__I__" src="" alt="barcode" class="h-14 mx-auto mb-2 block">
                                    <p id="generatedBarcodeText-__I__" class="font-mono text-xs tracking-[0.25em] text-slate-700 font-bold uppercase">—</p>
                                </div>
                                <button type="button" id="useGeneratedBarcodeBtn-__I__"
                                    class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2.5 rounded-xl font-bold text-sm transition-all shadow-md shadow-blue-200">
                                    <i class="fas fa-check mr-2"></i> Use This Barcode
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ══ EXISTING UW PALLET ══ --}}
                <div id="existingUwSection-__I__" class="hidden space-y-5">
                    <div>
                        <label class="block text-[11px] font-black text-slate-500 uppercase tracking-widest mb-2">
                            Select from Universal Waste Entries <span class="text-blue-500">(Completed only)</span>
                        </label>
                        <div class="relative">
                            <select id="uwPalletSelect-__I__"
                                class="w-full px-4 py-3.5 pr-10 border border-slate-200 rounded-xl text-sm bg-white font-semibold text-slate-700 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none appearance-none cursor-pointer">
                                <option value="">-- Select Pallet --</option>
                                @foreach ($uwEntries as $entry)
                                    <option value="{{ $entry->id }}"
                                        data-pallet="{{ $entry->pallet_number }}"
                                        data-name="{{ $entry->name }}"
                                        data-brand="{{ $entry->brand }}"
                                        data-model="{{ $entry->model }}"
                                        data-category="{{ $entry->category }}"
                                        data-client-id="{{ $entry->pallet?->client_id }}"
                                        data-client-name="{{ $entry->pallet?->client?->name }}"
                                        data-client-company="{{ $entry->pallet?->client?->company }}"
                                        data-client-email="{{ $entry->pallet?->client?->email }}">
                                        {{ $entry->pallet_number }}{{ $entry->pallet?->client ? ' — ' . ($entry->pallet->client->company ?: $entry->pallet->client->name) : '' }}{{ $entry->name ? ' | ' . $entry->name : '' }}{{ $entry->model ? ' (' . $entry->model . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                        </div>
                    </div>

                    {{-- Selected pallet preview card --}}
                    <div id="selectedUwPreviewCard-__I__" class="hidden">
                        <div class="rounded-2xl border border-blue-100 bg-blue-50/40 overflow-hidden">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-0">
                                <div class="flex flex-col items-center justify-center p-6 border-b md:border-b-0 md:border-r border-blue-100 bg-white">
                                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3">Pallet Barcode</p>
                                    <p id="selectedUwBarcodeNumber-__I__" class="text-lg font-black text-slate-800 tracking-wider font-mono mb-3">—</p>
                                    <div class="bg-white border border-slate-200 rounded-xl p-3 shadow-sm w-full max-w-[220px] text-center">
                                        <img id="selectedUwBarcodeImage-__I__" src="" alt="barcode" class="h-12 mx-auto mb-1 block">
                                        <p id="selectedUwBarcodeText-__I__" class="font-mono text-[11px] tracking-[0.25em] text-slate-700 font-bold uppercase">—</p>
                                    </div>
                                </div>

                                <div class="p-6 space-y-4">
                                    <div>
                                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">
                                            <i class="fas fa-user-tie mr-1 text-blue-400"></i> Client / Vendor
                                        </p>
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 bg-blue-100 rounded-full flex items-center justify-center shrink-0">
                                                <i class="fas fa-user text-blue-600 text-xs"></i>
                                            </div>
                                            <div>
                                                <p id="uwPreviewClientName-__I__" class="text-sm font-black text-slate-800">—</p>
                                                <p id="uwPreviewClientCompany-__I__" class="text-[11px] text-slate-500 font-semibold">—</p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="border-t border-blue-100 pt-4">
                                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">
                                            <i class="fas fa-box mr-1 text-blue-400"></i> Item Details
                                        </p>
                                        <div class="grid grid-cols-2 gap-3">
                                            <div class="bg-white rounded-xl border border-slate-100 p-3 shadow-sm">
                                                <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Name</p>
                                                <p id="uwPreviewName-__I__" class="text-sm font-bold text-slate-800 truncate">—</p>
                                            </div>
                                            <div class="bg-white rounded-xl border border-slate-100 p-3 shadow-sm">
                                                <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Model</p>
                                                <p id="uwPreviewModel-__I__" class="text-sm font-bold text-slate-800 truncate">—</p>
                                            </div>
                                            <div class="bg-white rounded-xl border border-slate-100 p-3 shadow-sm">
                                                <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Brand</p>
                                                <p id="uwPreviewBrand-__I__" class="text-sm font-bold text-slate-800 truncate">—</p>
                                            </div>
                                            <div class="bg-white rounded-xl border border-slate-100 p-3 shadow-sm">
                                                <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Category</p>
                                                <p id="uwPreviewCategory-__I__" class="text-sm font-bold text-slate-800 truncate">—</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <input type="hidden" id="activeBarcodeValue-__I__">
                <input type="hidden" id="activePalletNumber-__I__">
            </div>
        </div>

        {{-- ─────────────────────────────────────────────────────
             SECTION C: PALLET DETAILS
        ───────────────────────────────────────────────────────── --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white">
                <span class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center shrink-0 shadow shadow-blue-200">
                    <span class="text-white text-sm font-black">__N__</span>
                </span>
                <div>
                    <h3 class="text-[15px] font-black text-slate-800">Item #__N__ — Pallet Details</h3>
                    <p class="text-[11px] text-slate-400 font-medium">Weight, description and location details</p>
                </div>
            </div>

            <div class="p-6 md:p-8 space-y-6">

                {{-- Description & Count --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Description</label>
                        <input type="text" id="description-__I__"
                            placeholder="e.g., Mixed Electronics Pallet"
                            class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Estimated Item Count</label>
                        <input type="number" id="estimatedCount-__I__"
                            placeholder="e.g., 25" min="0"
                            class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none transition-all">
                    </div>
                </div>

                {{-- Weights --}}
                <div>
                    <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-3">Weight</label>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Gross Weight (lbs)</p>
                            <input type="number" id="grossWeight-__I__" step="0.1" min="0"
                                placeholder="0.00"
                                class="w-full bg-transparent border-none outline-none text-lg font-black text-slate-800 p-0">
                        </div>
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Tare Weight (lbs)</p>
                            <input type="number" id="tareWeight-__I__" step="0.1" min="0"
                                placeholder="0.00"
                                class="w-full bg-transparent border-none outline-none text-lg font-black text-slate-800 p-0">
                        </div>
                        <div class="bg-blue-600 rounded-xl p-4 flex flex-col justify-between">
                            <p class="text-[10px] font-black text-blue-200 uppercase tracking-widest mb-2">Calculated Net</p>
                            <p id="netWeightDisplay-__I__" class="text-lg font-black text-white">0.00 lbs</p>
                            <input type="hidden" id="netWeight-__I__" value="0">
                        </div>
                    </div>
                </div>

                {{-- Location & Marketing --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">
                            Put-away Location *
                        </label>
                        <input type="text" id="putAwayLocation-__I__"
                            placeholder="e.g., Warehouse A"
                            class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Marketing Reference</label>
                        <div class="relative">
                            <select id="marketingReference-__I__"
                                class="w-full px-4 py-3 pr-10 border border-slate-200 rounded-xl bg-white text-sm font-semibold text-slate-700 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none appearance-none transition-all">
                                @foreach ($marketingRefs as $ref)
                                    <option value="{{ $ref }}">{{ $ref }}</option>
                                @endforeach
                            </select>
                            <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                        </div>
                    </div>
                </div>

                {{-- Receiving Employee & Serial Number --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Receiving Employee</label>
                        <input type="text" id="receivingEmployee-__I__"
                            list="employeesList-__I__"
                            placeholder="Enter receiving employee name..."
                            class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none transition-all">
                        <datalist id="employeesList-__I__">
                            @foreach ($employees as $emp)
                                <option value="{{ $emp->name }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Serial Number</label>
                        <div class="flex gap-2">
                            <input type="text" id="serialNumber-__I__"
                                placeholder="Enter serial number..."
                                class="flex-1 border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none transition-all">
                            <button type="button" id="generateSerialBtn-__I__"
                                class="shrink-0 bg-blue-50 hover:bg-blue-600 hover:text-white border border-blue-200 text-blue-700 px-4 py-3 rounded-xl font-bold text-xs whitespace-nowrap transition-all flex items-center gap-1.5 shadow-sm">
                                <i class="fas fa-bolt"></i> Generate
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Notes --}}
                <div>
                    <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Notes / Additional Notes</label>
                    <textarea id="notes-__I__" rows="3"
                        placeholder="Additional notes about the pallet..."
                        class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none resize-none transition-all"></textarea>
                </div>

                {{-- Photo Upload --}}
                <div class="border-t border-slate-100 pt-6">
                    <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-4">
                        Pallet Photos & Files
                    </label>
                    <div id="uwExistingPhotos-__I__" class="hidden flex flex-wrap gap-3 mb-4"></div>
                    <div class="flex flex-wrap gap-3">
                        <div id="mainPhotoPreviews-__I__" class="flex flex-wrap gap-3 contents"></div>
                        <label class="cursor-pointer bg-slate-50 hover:bg-blue-50 border-2 border-dashed border-slate-200 hover:border-blue-300 px-6 py-5 rounded-2xl font-black text-[10px] text-slate-500 hover:text-blue-600 transition-all flex flex-col items-center justify-center min-w-[140px] text-center group">
                            <i class="fas fa-cloud-upload-alt text-2xl mb-2 text-slate-300 group-hover:text-blue-400 transition-colors"></i>
                            <span class="uppercase tracking-wider">Upload Image or File</span>
                            <input type="file" id="photoInput-__I__" multiple class="hidden" accept="*/*">
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
const shipmentRoutes = {
    barcode:      "{{ route('admin.shipment-intake.barcode') }}",
    jobNumber:    "{{ route('admin.shipment-intake.job-number') }}",
    clients:      "{{ route('admin.shipment-intake.clients') }}",
    createClient: "{{ route('admin.shipment-intake.create-client') }}",
    uwEntry:      "{{ route('admin.shipment-intake.uw-entry') }}",
    save:         "{{ route('admin.shipment-intake.save') }}",
};
const csrfToken = "{{ csrf_token() }}";
</script>
<script>
const shipApp = (() => {
    let itemSeq = 0;
    let selectedClientId = '';

    const $ = id => document.getElementById(id);

    // ── Alerts ──────────────────────────────────────────────────────
    function showAlert(msg, type = 'success') {
        const el = $('formAlert');
        const isOk = type === 'success';
        el.className = `mb-5 p-4 rounded-xl font-semibold flex items-center gap-3 text-sm border ${
            isOk ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-red-50 border-red-200 text-red-700'}`;
        el.innerHTML = `<i class="fas fa-${isOk ? 'check-circle' : 'exclamation-triangle'} text-base shrink-0"></i><span>${msg}</span>`;
        el.classList.remove('hidden');
        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        setTimeout(() => el.classList.add('hidden'), 5000);
    }

    // ── Item blocks ──────────────────────────────────────────────────
    function addItem() {
        const idx = itemSeq++;
        const tpl = $('itemTpl');
        const wrap = document.createElement('div');
        wrap.innerHTML = tpl.innerHTML.replace(/__I__/g, idx).replace(/__N__/g, idx + 1);
        const block = wrap.firstElementChild;
        $('itemsList').appendChild(block);
        initItem(block, idx);
        return block;
    }

    function initItem(block, idx) {
        const q = id => block.querySelector('#' + id);

        // Remove button only for additional items
        const removeBtn = block.querySelector('.removeItemBtn');
        if (idx === 0) { removeBtn.classList.add('hidden'); }
        else { removeBtn.classList.remove('hidden'); removeBtn.addEventListener('click', () => block.remove()); }

        // Barcode
        q('regenerateBarcodeBtn-' + idx).addEventListener('click', () => generateBarcode(block, idx));
        q('useGeneratedBarcodeBtn-' + idx).addEventListener('click', () => activateBarcode(block, idx));

        // Existing UW toggle
        q('hasExistingUwPallet-' + idx).addEventListener('change', e => {
            if (e.target.checked) {
                q('newBarcodeSection-' + idx).classList.add('hidden');
                q('existingUwSection-' + idx).classList.remove('hidden');
            } else {
                q('existingUwSection-' + idx).classList.add('hidden');
                q('newBarcodeSection-' + idx).classList.remove('hidden');
            }
        });
        q('uwPalletSelect-' + idx).addEventListener('change', () => onUwPalletSelected(block, idx));

        // Weights
        q('grossWeight-' + idx).addEventListener('input', () => calcNet(block, idx));
        q('tareWeight-' + idx).addEventListener('input', () => calcNet(block, idx));

        // Serial
        q('generateSerialBtn-' + idx).addEventListener('click', () => {
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            let out = 'SN-';
            for (let i = 0; i < 10; i++) out += chars.charAt(Math.floor(Math.random() * chars.length));
            q('serialNumber-' + idx).value = out;
        });

        // Photos
        q('photoInput-' + idx).addEventListener('change', e => addPhotoPreviews(block, idx, e.target.files));

        // Initial barcode
        generateBarcode(block, idx);
    }

    function calcNet(block, idx) {
        const g = parseFloat(block.querySelector('#grossWeight-' + idx).value) || 0;
        const t = parseFloat(block.querySelector('#tareWeight-' + idx).value) || 0;
        const n = Math.max(0, g - t);
        block.querySelector('#netWeightDisplay-' + idx).textContent = n.toFixed(2) + ' lbs';
        block.querySelector('#netWeight-' + idx).value = n.toFixed(2);
    }

    function generateBarcode(block, idx) {
        fetch(shipmentRoutes.barcode).then(r => r.json()).then(data => {
            if (!data.success) return;
            block.querySelector('#generatedBarcodeNumber-' + idx).textContent = data.number;
            block.querySelector('#generatedBarcodeImage-' + idx).src = data.base64;
            block.querySelector('#generatedBarcodeText-' + idx).textContent = data.number;
            block.querySelector('#generatedBarcodeDisplay-' + idx).classList.remove('hidden');
        });
    }

    function activateBarcode(block, idx) {
        const number = block.querySelector('#generatedBarcodeNumber-' + idx).textContent;
        block.querySelector('#activeBarcodeValue-' + idx).value = number;
        block.querySelector('#activePalletNumber-' + idx).value = number;
        block.querySelector('#activeBarcodeLabel-' + idx).textContent = number;
        block.querySelector('#activeBarcodeSection-' + idx).classList.remove('hidden');
    }

    // ── UW pallet selected ───────────────────────────────────────────
    function onUwPalletSelected(block, idx) {
        const sel = block.querySelector('#uwPalletSelect-' + idx);
        const opt = sel.options[sel.selectedIndex];

        if (!opt.value) {
            block.querySelector('#selectedUwPreviewCard-' + idx).classList.add('hidden');
            block.querySelector('#uwExistingPhotos-' + idx).classList.add('hidden');
            block.querySelector('#uwExistingPhotos-' + idx).innerHTML = '';
            block._existingPhotos = [];
            return;
        }

        const palletNum = opt.dataset.pallet;
        block.querySelector('#activePalletNumber-' + idx).value = palletNum;
        block.querySelector('#activeBarcodeValue-' + idx).value = palletNum;

        block.querySelector('#uwPreviewClientName-' + idx).textContent    = opt.dataset.clientName    || '—';
        block.querySelector('#uwPreviewClientCompany-' + idx).textContent  = opt.dataset.clientCompany || (opt.dataset.clientEmail || '—');
        block.querySelector('#uwPreviewName-' + idx).textContent           = opt.dataset.name     || '—';
        block.querySelector('#uwPreviewModel-' + idx).textContent          = opt.dataset.model    || '—';
        block.querySelector('#uwPreviewBrand-' + idx).textContent          = opt.dataset.brand    || '—';
        block.querySelector('#uwPreviewCategory-' + idx).textContent       = opt.dataset.category || '—';
        block.querySelector('#selectedUwBarcodeNumber-' + idx).textContent = palletNum;
        block.querySelector('#selectedUwBarcodeText-' + idx).textContent   = palletNum;
        block.querySelector('#selectedUwPreviewCard-' + idx).classList.remove('hidden');

        fetch(`${shipmentRoutes.uwEntry}?id=${opt.value}`)
            .then(r => r.json())
            .then(data => {
                if (!data.success) return;
                block.querySelector('#selectedUwBarcodeImage-' + idx).src = data.barcode_base64;

                if (data.item.client_name)    block.querySelector('#uwPreviewClientName-' + idx).textContent    = data.item.client_name;
                if (data.item.client_company) block.querySelector('#uwPreviewClientCompany-' + idx).textContent = data.item.client_company;
                if (data.item.name)           block.querySelector('#uwPreviewName-' + idx).textContent          = data.item.name;
                if (data.item.model)          block.querySelector('#uwPreviewModel-' + idx).textContent         = data.item.model;
                if (data.item.brand)          block.querySelector('#uwPreviewBrand-' + idx).textContent         = data.item.brand;
                if (data.item.category)       block.querySelector('#uwPreviewCategory-' + idx).textContent      = data.item.category;

                // Populate pallet details
                block.querySelector('#description-' + idx).value       = data.item.name || '';
                block.querySelector('#estimatedCount-' + idx).value    = data.item.quantity ?? '';
                block.querySelector('#grossWeight-' + idx).value       = data.item.weight ?? '';
                block.querySelector('#putAwayLocation-' + idx).value   = data.item.item_placement || '';
                block.querySelector('#receivingEmployee-' + idx).value = data.item.receiving_employee || '';
                block.querySelector('#serialNumber-' + idx).value      = data.item.serial_number || '';
                block.querySelector('#notes-' + idx).value             = data.item.notes || '';
                calcNet(block, idx);

                renderExistingPhotos(block, idx, data.item.photos || []);
                block._existingPhotos = data.item.photos || [];
            });
    }

    function renderExistingPhotos(block, idx, photos) {
        const container = block.querySelector('#uwExistingPhotos-' + idx);
        container.innerHTML = '';
        if (!photos || !photos.length) { container.classList.add('hidden'); return; }
        photos.forEach(src => {
            const isImg = typeof src === 'string' && (src.startsWith('data:image') || /\.(png|jpe?g|gif|webp|bmp|svg)$/i.test(src));
            const isZip = typeof window.isZipFile === 'function' && window.isZipFile(src);
            const thumb = document.createElement('div');
            thumb.className = 'group relative w-24 h-24 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 flex items-center justify-center shadow-sm';
            if (isImg) {
                thumb.innerHTML = `<img src="${src}" class="w-full h-full object-cover">`;
            } else {
                const iconCls = isZip ? 'fa-file-archive text-amber-500' : 'fa-file-alt text-blue-300';
                const label = isZip ? 'ZIP Archive' : 'File';
                thumb.innerHTML = `
                    <div class="text-center px-2">
                        <i class="fas ${iconCls} text-2xl mb-1"></i>
                        <p class="text-[9px] font-bold text-slate-600 break-all leading-tight">${label}</p>
                    </div>
                    <div class="absolute inset-0 bg-slate-900/75 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-1.5">
                        ${isZip ? `<button type="button" class="shipment-zip-preview w-7 h-7 rounded-lg bg-amber-500 hover:bg-amber-600 text-white flex items-center justify-center text-xs shadow" title="Preview ZIP"><i class="fas fa-eye"></i></button>` : ''}
                        <button type="button" class="shipment-file-dl w-7 h-7 rounded-lg bg-blue-600 hover:bg-blue-700 text-white flex items-center justify-center text-xs shadow" title="Download"><i class="fas fa-download"></i></button>
                    </div>
                `;
                thumb.querySelector('.shipment-zip-preview')?.addEventListener('click', () => window.openZipPreview && window.openZipPreview(src, 'archive.zip'));
                thumb.querySelector('.shipment-file-dl')?.addEventListener('click', () => window.downloadFileItem && window.downloadFileItem(src, isZip ? 'archive.zip' : 'attachment'));
            }
            container.appendChild(thumb);
        });
        container.classList.remove('hidden');
    }

    function addPhotoPreviews(block, idx, files) {
        const container = block.querySelector('#mainPhotoPreviews-' + idx);
        Array.from(files).forEach(file => {
            const isImg = file.type && file.type.startsWith('image/');
            const isZip = (typeof window.isZipFile === 'function' && window.isZipFile(file)) || (file.name || '').toLowerCase().endsWith('.zip');
            const thumb = document.createElement('div');
            thumb.className = 'group relative w-24 h-24 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 flex items-center justify-center shadow-sm';
            if (isImg) {
                const reader = new FileReader();
                reader.onload = e => {
                    thumb.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`;
                };
                reader.readAsDataURL(file);
            } else {
                const iconCls = isZip ? 'fa-file-archive text-amber-500' : 'fa-file-alt text-blue-400';
                thumb.innerHTML = `
                    <div class="text-center px-2">
                        <i class="fas ${iconCls} text-2xl mb-1"></i>
                        <p class="text-[9px] font-bold text-slate-600 break-all leading-tight">${file.name.substring(0, 15)}</p>
                    </div>
                    <div class="absolute inset-0 bg-slate-900/75 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-1.5">
                        ${isZip ? `<button type="button" class="shipment-zip-preview w-7 h-7 rounded-lg bg-amber-500 hover:bg-amber-600 text-white flex items-center justify-center text-xs shadow" title="Preview ZIP"><i class="fas fa-eye"></i></button>` : ''}
                        <button type="button" class="shipment-file-dl w-7 h-7 rounded-lg bg-blue-600 hover:bg-blue-700 text-white flex items-center justify-center text-xs shadow" title="Download"><i class="fas fa-download"></i></button>
                    </div>
                `;
                thumb.querySelector('.shipment-zip-preview')?.addEventListener('click', () => window.openZipPreview && window.openZipPreview(file, file.name));
                thumb.querySelector('.shipment-file-dl')?.addEventListener('click', () => window.downloadFileItem && window.downloadFileItem(file, file.name));
            }
            container.appendChild(thumb);
        });
    }

    // ── Client card ──────────────────────────────────────────────────
    function updateClientCard(opt) {
        if (!opt || !opt.value) {
            $('selectedClientDisplay').classList.add('hidden');
            selectedClientId = ''; return;
        }
        selectedClientId = opt.value;
        const name = opt.dataset.name || opt.textContent.split('—')[0].trim();
        const meta = [opt.dataset.company, opt.dataset.email].filter(Boolean).join(' · ') || opt.dataset.phone || '';
        $('selectedClientName').textContent = name;
        $('selectedClientMeta').textContent = meta || 'No additional info';
        $('selectedClientDisplay').classList.remove('hidden');
    }

    // ── Collect items ────────────────────────────────────────────────
    function collectItems() {
        const blocks = $('itemsList').querySelectorAll('.itemBlock');
        const items = [];
        blocks.forEach((block, i) => {
            const val = id => block.querySelector('#' + id).value;
            const files = block.querySelector('#photoInput-' + i).files;
            items.push({
                barcode_number: val('activeBarcodeValue-' + i),
                pallet_number: val('activePalletNumber-' + i),
                universal_waste_item_id: val('uwPalletSelect-' + i),
                description: val('description-' + i),
                estimated_count: val('estimatedCount-' + i),
                gross_weight: val('grossWeight-' + i),
                tare_weight: val('tareWeight-' + i),
                net_weight: val('netWeight-' + i),
                put_away_location: val('putAwayLocation-' + i),
                marketing_reference: val('marketingReference-' + i),
                receiving_employee: val('receivingEmployee-' + i),
                serial_number: val('serialNumber-' + i),
                notes: val('notes-' + i),
                _files: Array.from(files),
                _existing: block._existingPhotos || [],
            });
        });
        return items;
    }

    // ── Save ─────────────────────────────────────────────────────────
    async function saveShipment() {
        const btn = $('saveShipmentBtn');
        if (!$('clientSelect').value) return showAlert('Please select a Client/Vendor.', 'error');

        const items = collectItems();
        if (!items.length) return showAlert('Add at least one item.', 'error');
        for (let i = 0; i < items.length; i++) {
            if (!items[i].put_away_location.trim()) return showAlert(`Put-away Location is required for Item #${i + 1}.`, 'error');
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Saving...';

        try {
            const fd = new FormData();
            fd.append('_token', csrfToken);
            fd.append('intake_date', $('intakeDate').value);
            fd.append('client_id', $('clientSelect').value);
            fd.append('job_no', $('jobNo').value);

            items.forEach((it, i) => {
                Object.keys(it).forEach(k => {
                    if (k === '_files') return;
                    fd.append(`items[${i}][${k}]`, it[k]);
                });
                it._files.forEach((f, j) => fd.append(`items[${i}][photos][${j}]`, f));
                it._existing.forEach((p, j) => fd.append(`items[${i}][existing_photos][${j}]`, p));
            });

            const data = await fetch(shipmentRoutes.save, { method: 'POST', body: fd }).then(r => r.json());
            if (data.success) { window.location.href = "{{ route('admin.downstream-vendor.index') }}"; }
            else              { showAlert(data.message || 'Could not save. Please try again.', 'error'); }
        } catch (e) {
            showAlert('Network error: ' + e.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save mr-1"></i> Save Shipment Intake';
        }
    }

    // ── Reset ────────────────────────────────────────────────────────
    function resetForm() {
        $('shipmentIntakeForm').reset();
        if (window.jQuery && jQuery.fn.select2) {
            jQuery('#clientSelect').val('').trigger('change.select2');
        }
        selectedClientId = '';
        itemSeq = 0;
        $('itemsList').innerHTML = '';
        addItem();
        $('selectedClientDisplay').classList.add('hidden');
        $('newClientFormSection').classList.add('hidden');
    }

    // ── Init ─────────────────────────────────────────────────────────
    function init() {
        addItem();

        $('addItemBtn').addEventListener('click', addItem);

        if (window.jQuery && jQuery.fn.select2) {
            jQuery('#clientSelect').select2({
                width: '100%',
                placeholder: '-- Select Client --',
                allowClear: true,
            }).on('change', function () {
                const selectEl = $('clientSelect');
                updateClientCard(selectEl.options[selectEl.selectedIndex]);
            });
        } else {
            $('clientSelect').addEventListener('change', e => updateClientCard(e.target.options[e.target.selectedIndex]));
        }

        $('toggleNewClientBtn').addEventListener('click', () =>
            $('newClientFormSection').classList.toggle('hidden'));
        $('cancelNewClientBtn').addEventListener('click', () =>
            $('newClientFormSection').classList.add('hidden'));

        $('createClientBtn').addEventListener('click', async () => {
            const name = $('newClientName').value.trim();
            if (!name) return showAlert('Client name is required.', 'error');
            const fd = new FormData();
            fd.append('_token', csrfToken);
            fd.append('name', name);
            fd.append('email', $('newClientEmail').value.trim());
            fd.append('phone', $('newClientPhone').value.trim());
            fd.append('company', $('newClientCompany').value.trim());
            fd.append('address', $('newClientAddress').value.trim());
            const data = await fetch(shipmentRoutes.createClient, { method: 'POST', body: fd }).then(r => r.json());
            if (data.success) {
                const opt = document.createElement('option');
                opt.value = data.client.id;
                opt.textContent = data.client.name + (data.client.company ? ' — ' + data.client.company : '');
                opt.dataset.name = data.client.name;
                opt.dataset.email = data.client.email;
                opt.dataset.phone = data.client.phone;
                opt.dataset.company = data.client.company;
                $('clientSelect').appendChild(opt);
                $('clientSelect').value = data.client.id;
                if (window.jQuery && jQuery.fn.select2) {
                    jQuery('#clientSelect').trigger('change.select2');
                }
                updateClientCard(opt);
                $('newClientFormSection').classList.add('hidden');
                showAlert('Client created & selected!', 'success');
            } else {
                showAlert(data.message || 'Could not create client.', 'error');
            }
        });

        $('generateJobNoBtn').addEventListener('click', () =>
            fetch(shipmentRoutes.jobNumber).then(r => r.json()).then(d => { if (d.success) $('jobNo').value = d.job_no; }));

        $('saveShipmentBtn').addEventListener('click', saveShipment);
        $('resetFormBtn').addEventListener('click', resetForm);
    }

    document.addEventListener('DOMContentLoaded', init);
    return { calcNet };
})();
</script>
@endpush