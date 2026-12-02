@extends('layouts.admin')

@section('content')
@php
    $invoiceCategories = collect($invoiceCategories ?? [])->filter()->values();
@endphp
<div class="w-full animate-in fade-in duration-500">
    <div class="flex flex-wrap justify-between items-center gap-4 mb-8">
        <div>
            <h1 class="text-3xl font-bold text-[#1e293b] tracking-tight">All Invoices</h1>
        </div>
        <div class="flex items-center gap-3">
            <button id="bulkDeleteInvoicesBtn" type="button" disabled
                class="bg-red-50 hover:bg-red-600 text-red-600 hover:text-white px-5 py-3 rounded-xl font-bold text-[14px] flex items-center border border-red-200 transition-all disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-red-50 disabled:hover:text-red-600 shadow-sm">
                <i class="fas fa-trash-alt mr-2"></i> Delete Selected (<span id="selectedInvoiceCount">0</span>)
            </button>
            <a href="{{ route('admin.sales.invoices.create') }}" class="bg-[#2563eb] hover:bg-blue-700 text-white px-6 py-3 rounded-xl font-bold text-[15px] flex items-center shadow-lg shadow-blue-500/20 transition-all">
                <i class="fas fa-plus mr-2 text-sm"></i> Create Invoice
            </a>
        </div>
    </div>

    <form id="bulkDeleteForm" action="{{ route('admin.sales.invoices.bulk-delete') }}" method="POST" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    @if (session('success'))
        <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-bold text-emerald-700">
            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
        </div>
    @endif
    @if (session('warning'))
        <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm font-bold text-amber-800">
            <i class="fas fa-exclamation-triangle mr-2"></i> {{ session('warning') }}
        </div>
    @endif
    @if (session('error'))
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-bold text-red-700">
            <i class="fas fa-times-circle mr-2"></i> {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-bold text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="bg-white p-4 rounded-2xl shadow-sm border border-[#f1f5f9] mb-8">
        <form id="invoiceFilters" class="flex flex-wrap items-center gap-3">
            <label class="relative min-w-[180px] flex-1 sm:flex-none">
                <span class="sr-only">Invoice date</span>
                <i class="fas fa-calendar-alt absolute left-4 top-1/2 -translate-y-1/2 text-slate-300 text-sm pointer-events-none"></i>
                <input id="invoice-date-filter" type="date"
                    class="w-full h-12 rounded-2xl border border-slate-100 bg-[#f8fafc] pl-11 pr-4 text-sm font-bold text-slate-600 outline-none transition focus:border-blue-200 focus:bg-white focus:ring-4 focus:ring-blue-500/10">
            </label>

            <label class="relative min-w-[210px] flex-1 sm:flex-none">
                <span class="sr-only">Payment method</span>
                <select id="invoice-method-filter"
                    class="w-full h-12 appearance-none rounded-2xl border border-slate-100 bg-[#f8fafc] pl-4 pr-10 text-sm font-bold text-slate-600 outline-none transition focus:border-blue-200 focus:bg-white focus:ring-4 focus:ring-blue-500/10">
                    <option value="">All Payment Methods</option>
                    <option value="cash">Cash</option>
                    <option value="square_card">Square Card</option>
                    <option value="cheque">Cheque</option>
                </select>
                <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-[10px] text-slate-300 pointer-events-none"></i>
            </label>

            <label class="relative min-w-[150px] flex-1 sm:flex-none">
                <span class="sr-only">Invoice status</span>
                <select id="invoice-status-filter"
                    class="w-full h-12 appearance-none rounded-2xl border border-slate-100 bg-[#f8fafc] pl-4 pr-10 text-sm font-bold text-slate-600 outline-none transition focus:border-blue-200 focus:bg-white focus:ring-4 focus:ring-blue-500/10">
                    <option value="">All Statuses</option>
                    <option value="paid">Paid</option>
                    <option value="unpaid">Unpaid</option>
                </select>
                <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-[10px] text-slate-300 pointer-events-none"></i>
            </label>

            <label class="relative min-w-[180px] flex-1 sm:flex-none">
                <span class="sr-only">Payment type</span>
                <select id="invoice-payment-filter"
                    class="w-full h-12 appearance-none rounded-2xl border border-slate-100 bg-[#f8fafc] pl-4 pr-10 text-sm font-bold text-slate-600 outline-none transition focus:border-blue-200 focus:bg-white focus:ring-4 focus:ring-blue-500/10">
                    <option value="">All Payment</option>
                    <option value="in_store">In store payment</option>
                    <option value="online">Online payment</option>
                </select>
                <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-[10px] text-slate-300 pointer-events-none"></i>
            </label>


            <label class="relative min-w-[210px] flex-1 sm:flex-none">
                <span class="sr-only">Invoice category</span>
                <select id="invoice-category-filter"
                    class="w-full h-12 appearance-none rounded-2xl border border-slate-100 bg-[#f8fafc] pl-4 pr-10 text-sm font-bold text-slate-600 outline-none transition focus:border-blue-200 focus:bg-white focus:ring-4 focus:ring-blue-500/10">
                    <option value="">All Categories</option>
                    @foreach ($invoiceCategories as $category)
                        <option value="{{ $category }}">{{ $category }}</option>
                    @endforeach
                </select>
                <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-[10px] text-slate-300 pointer-events-none"></i>
            </label>

            <div class="relative min-w-[260px] flex-[2_1_320px]">
                <i class="fas fa-search absolute left-5 top-1/2 -translate-y-1/2 text-slate-300 text-sm"></i>
                <input id="invoice-search-filter" type="search" placeholder="Filter by invoice, customer, email..."
                    class="w-full h-12 rounded-2xl border border-slate-100 bg-white pl-12 pr-5 text-sm font-semibold text-[#475569] placeholder-[#94a3b8] outline-none transition focus:border-blue-200 focus:ring-4 focus:ring-blue-500/10">
            </div>

            <button id="invoice-clear-filters" type="button"
                class="h-12 rounded-2xl bg-slate-100 px-5 text-sm font-black text-slate-500 transition hover:bg-slate-200 hover:text-slate-700">
                Clear
            </button>
        </form>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <label class="inline-flex items-center gap-2 text-[11px] font-black uppercase tracking-widest text-slate-500 cursor-pointer select-none">
            <input id="selectAllInvoices" type="checkbox"
                class="h-4 w-4 cursor-pointer rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                aria-label="Select all invoices on this page"
                title="Select all invoices">
            Select All
        </label>
        <span id="invoice-list-count" class="text-[11px] font-black uppercase tracking-widest text-slate-400"></span>
    </div>

    <div id="invoice-grid" class="grid grid-cols-1 md:grid-cols-2 gap-6">
        @php $invoiceRows = $invoiceRows ?? collect(); @endphp

        @foreach($invoiceRows as $invoice)
        @php
            $invoiceSearch = strtolower(implode(' ', [
                $invoice['num'],
                $invoice['client'],
                $invoice['email'],
                $invoice['phone'],
                $invoice['company'],
                $invoice['address'],
                $invoice['customer_address'],
                $invoice['val'],
                $invoice['status'],
                $invoice['payment_method_label'],
                $invoice['payment_type_label'],
                $invoice['type_label'],
                $invoice['category_label'],
                implode(' ', $invoice['categories'] ?? []),
            ]));
            $invoiceCategoriesValue = strtolower(implode('|', $invoice['categories'] ?? []));
            $invoiceCardAccent = match (true) {
                ($invoice['status'] ?? '') === 'Paid' => 'border-emerald-300 bg-emerald-50/40 ring-1 ring-emerald-100/30',
                ($invoice['status'] ?? '') === 'Unpaid' => 'border-amber-300 bg-amber-50/40 ring-1 ring-amber-100/30',
                default => 'border-slate-200 bg-white hover:border-slate-300',
            };
        @endphp
        <div class="product-card flex h-full flex-col rounded-2xl border p-5 shadow-sm transition-all duration-300 hover:shadow-md {{ $invoiceCardAccent }}"
            data-invoice-row
            data-row-key="{{ $invoice['row_key'] ?? $invoice['id'] }}"
            data-invoice-date="{{ $invoice['date_value'] }}"
            data-payment-method="{{ $invoice['payment_method'] }}"
            data-payment-type="{{ $invoice['payment_type'] }}"
            data-invoice-type="{{ $invoice['type'] }}"
            data-invoice-categories="{{ $invoiceCategoriesValue }}"
            data-invoice-status="{{ strtolower($invoice['status']) }}"
            data-invoice-search="{{ $invoiceSearch }}">

            <div class="flex items-start justify-between gap-3">
                <div class="flex min-w-0 items-center gap-2">
                    <input type="checkbox" value="{{ $invoice['row_key'] ?? $invoice['id'] }}"
                        class="invoice-checkbox h-4 w-4 shrink-0 cursor-pointer rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        aria-label="Select invoice {{ $invoice['num'] }}">
                    <span class="inline-flex shrink-0 items-center rounded-lg border border-slate-300 bg-slate-900 px-2.5 py-0.5 text-xs font-black uppercase tracking-wide text-white shadow-xs">{{ $invoice['num'] }}</span>
                </div>
                <div class="flex shrink-0 flex-col items-end gap-1">
                    <span class="inline-flex items-center rounded-lg px-3 py-1 text-[10px] font-black uppercase {{ $invoice['status_class'] ?? ($invoice['status'] == 'Paid' ? 'bg-emerald-100 text-emerald-600' : 'bg-orange-100 text-orange-600') }} shadow-sm">
                        {{ $invoice['status'] }}
                    </span>
                    @if(!empty($invoice['square_status']))
                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[9px] font-black uppercase tracking-wide {{ $invoice['square_badge_class'] ?? 'bg-slate-100 text-slate-600' }}">
                            <i class="fas fa-credit-card text-[8px]"></i> {{ strtoupper($invoice['square_status']) }}
                        </span>
                    @endif
                </div>
            </div>

            <h3 class="mt-3 min-w-0 break-words text-base font-extrabold leading-snug tracking-tight text-slate-900 sm:text-lg">{{ $invoice['client'] ?: 'No customer' }}</h3>

            <div class="mt-2 flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-700"><i class="fa-solid fa-building text-[10px]"></i> {{ $invoice['company'] ?: 'No company' }}</span>
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400"><i class="fa-regular fa-clock text-[10px]"></i> {{ $invoice['date'] }}</span>
                @if(!empty($invoice['due_date']))
                    <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[10px] font-bold text-amber-700">Due: {{ $invoice['due_date'] }}</span>
                @endif
            </div>

            <div class="mt-4 grid grid-cols-4 gap-2">
                @if (!empty($invoice['pictures']))
                    @php $galleryJson = json_encode($invoice['pictures']); @endphp
                    @if ($invoice['first_is_image'])
                        <a href="javascript:void(0)" class="relative block aspect-square overflow-hidden rounded-xl border border-slate-100 bg-slate-50 transition duration-200 hover:scale-[1.02] hover:shadow-sm cursor-pointer" onclick="openImageGallery({{ $galleryJson }}, 'Invoice #{{ $invoice['num'] }}')" title="Click to view media">
                            <img src="{{ $invoice['first_picture'] }}" class="h-full w-full object-cover" onerror="this.onerror=null;this.src='/images/placeholder.png'">
                        </a>
                    @else
                        <a href="javascript:void(0)" class="relative flex aspect-square flex-col items-center justify-center gap-1 overflow-hidden rounded-xl border border-slate-200 bg-slate-100 transition duration-200 hover:scale-[1.02] hover:shadow-sm cursor-pointer" onclick="openImageGallery({{ $galleryJson }}, 'Invoice #{{ $invoice['num'] }}')" title="{{ $invoice['first_file_name'] ?: 'View attachment' }}">
                            <i class="fas {{ $invoice['first_icon'] ?: 'fa-file text-slate-500' }} text-lg"></i>
                        </a>
                    @endif
                @else
                    <div class="col-span-4 flex h-24 items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/50 text-slate-400">
                        <div class="text-center">
                            <i class="fa-regular fa-image text-xl mb-1 block"></i>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">No Media</span>
                        </div>
                    </div>
                @endif
            </div>

            <div class="mt-4 flex-1 space-y-3 border-t border-slate-100 pt-4">
                <dl class="grid grid-cols-2 gap-3 text-xs font-semibold text-slate-500">
                    <div class="min-w-0">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Email</dt>
                        <dd class="mt-1 truncate font-semibold text-slate-600">{{ $invoice['email'] ?: 'No email' }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Phone</dt>
                        <dd class="mt-1 truncate font-semibold text-slate-600">{{ $invoice['phone'] ?: 'No phone' }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Address</dt>
                        <dd class="mt-1 truncate font-semibold text-slate-600">{{ $invoice['customer_address'] ?: 'No address' }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Method</dt>
                        <dd class="mt-1 truncate font-black uppercase tracking-wide text-slate-500">{{ $invoice['payment_method_label'] }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Payment</dt>
                        <dd class="mt-1 truncate font-black uppercase tracking-wide text-indigo-600">{{ $invoice['payment_type_label'] }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total</dt>
                        <dd class="mt-1 text-[15px] font-black tracking-tight text-emerald-600">{{ $invoice['val'] }}</dd>
                    </div>
                </dl>
                @if(!empty($invoice['square_reminder_count']) && $invoice['square_reminder_count'] > 0)
                    <p class="inline-flex items-center gap-1 text-[9px] font-bold text-amber-600" title="Last reminded: {{ $invoice['square_reminded_at'] ?? 'Recently' }}">
                        <i class="fas fa-bell text-[8px]"></i> Reminded ({{ $invoice['square_reminder_count'] }})
                    </p>
                @endif
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                @if(($invoice['type'] ?? '') === 'service' && empty($invoice['is_paid']))
                    @php $remindMsgB64 = base64_encode($invoice['default_reminder_message'] ?? ''); @endphp
                    <button type="button" title="Send Square Payment Reminder"
                        data-square-remind-btn onclick="triggerSquareRemind(this)"
                        data-url="{{ $invoice['remind_square_url'] }}"
                        data-invoice-number="{{ $invoice['num'] }}"
                        data-customer-name="{{ $invoice['client'] }}"
                        data-customer-email="{{ $invoice['email'] }}"
                        data-amount="{{ $invoice['val'] }}"
                        data-due-date="{{ $invoice['due_date'] ?? 'Upon receipt' }}"
                        data-has-square="{{ !empty($invoice['has_square']) ? '1' : '0' }}"
                        data-square-url="{{ $invoice['square_public_url'] ?? '' }}"
                        data-reminder-count="{{ (int) ($invoice['square_reminder_count'] ?? 0) }}"
                        data-last-reminded="{{ $invoice['square_reminded_at'] ?? '' }}"
                        data-message-b64="{{ $remindMsgB64 }}"
                        class="relative inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600 transition-all hover:bg-amber-600 hover:text-white active:scale-90">
                        <i class="fas fa-bell text-[11px]"></i>
                    </button>
                @endif
                @if(!empty($invoice['send_square_url']) && empty($invoice['has_square']) && ($invoice['type'] ?? '') === 'service')
                    <form action="{{ $invoice['send_square_url'] }}" method="POST" class="inline-flex">
                        @csrf
                        <button type="submit" title="Send via Square" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 transition-all hover:bg-emerald-600 hover:text-white active:scale-90">
                            <i class="fas fa-paper-plane text-[11px]"></i>
                        </button>
                    </form>
                @endif
                @if(($invoice['type'] ?? '') === 'repair')
                    @if(!empty($invoice['has_invoice']) && !empty($invoice['invoice_url']))
                        <a href="{{ $invoice['invoice_url'] }}" title="View Linked Invoice" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600 transition-all hover:bg-blue-600 hover:text-white active:scale-90">
                            <i class="fas fa-file-invoice text-[11px]"></i>
                        </a>
                    @else
                        <a href="{{ $invoice['create_invoice_url'] }}" title="Create Invoice for this Repair Intake" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 transition-all hover:bg-emerald-600 hover:text-white active:scale-90">
                            <i class="fas fa-file-invoice-dollar text-[11px]"></i>
                        </a>
                    @endif
                @endif
                <a href="{{ $invoice['view_url'] }}" title="View" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-slate-50 text-slate-400 transition-all hover:bg-slate-900 hover:text-white active:scale-90">
                    <i class="fas fa-eye text-[11px]"></i>
                </a>
                <a href="{{ $invoice['edit_url'] }}" title="Edit" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600 transition-all hover:bg-slate-200 active:scale-90">
                    <i class="fas fa-edit text-[11px]"></i>
                </a>
                @if (!empty($invoice['print_url']))
                    <button type="button" title="Print" onclick="openInvoiceReceiptModal('{{ $invoice['print_url'] }}')" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600 transition-all hover:bg-amber-600 hover:text-white active:scale-90">
                        <i class="fas fa-print text-[11px]"></i>
                    </button>
                @endif

                <span class="flex-1"></span>

                @if (!empty($invoice['delete_url']))
                    <form action="{{ $invoice['delete_url'] }}" method="POST" class="inline-flex">
                        @csrf
                        @method('DELETE')
                        <button type="button" title="Delete" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-400 transition-all hover:bg-red-500 hover:text-white active:scale-90" onclick="if (confirm('{{ $invoice['delete_confirm'] ?? 'Delete this invoice?' }}')) this.closest('form').submit();">
                            <i class="fas fa-trash text-[11px]"></i>
                        </button>
                    </form>
                @endif
            </div>
        </div>
        @endforeach

        <div id="invoice-empty-state" class="col-span-1 md:col-span-2 {{ count($invoiceRows) > 0 ? 'hidden' : '' }} rounded-2xl border border-dashed border-slate-200 bg-white px-6 py-16 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-50 shadow-sm text-slate-400 border border-slate-100">
                <i class="fa-regular fa-folder-open text-2xl"></i>
            </div>
            <p class="mt-4 text-sm font-bold text-slate-800">No invoices match these filters</p>
            <p class="mt-1 text-xs text-slate-400 font-medium">Adjust your search or create a new invoice.</p>
        </div>
    </div>

    <div id="invoice-pagination" class="mt-6"></div>

    <div id="invoiceReceiptModal" class="hidden fixed inset-0 z-[120] flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/70 backdrop-blur-sm" onclick="closeInvoiceReceiptModal()"></div>
        <div class="relative flex h-[92vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex flex-col gap-3 border-b border-slate-200 bg-slate-50 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-lg font-black text-slate-800">Invoice Receipt</h3>
                    <p class="text-xs font-semibold text-slate-500">Professional invoice preview</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                    <button id="invoiceReceiptPrintButton" type="button" onclick="printInvoiceReceiptPreview()" disabled
                        class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-50">
                        <i class="fas fa-print mr-2"></i> Print
                    </button>
                    <button type="button" onclick="closeInvoiceReceiptModal()"
                        class="flex h-9 w-9 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-100">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div class="relative flex-1 bg-slate-100">
                <div id="invoiceReceiptLoading" class="absolute inset-0 z-10 flex items-center justify-center bg-slate-100">
                    <div class="rounded-xl border border-slate-200 bg-white px-6 py-5 text-center shadow-sm">
                        <div class="mx-auto mb-3 h-10 w-10 animate-spin rounded-full border-4 border-slate-200 border-t-amber-600"></div>
                        <div class="text-sm font-black text-slate-800">Loading invoice receipt</div>
                        <div class="mt-1 text-xs text-slate-500">Preparing preview...</div>
                    </div>
                </div>
                <iframe id="invoiceReceiptIframe" src="about:blank" class="h-full w-full border-0 bg-white"></iframe>
            </div>
        </div>
    </div>

    @include('admin.partials.image-gallery-modal')
    @include('admin.sales.partials.square-remind-modal')
</div>
@endsection

@push('scripts')
<script>
    function openInvoiceReceiptModal(previewUrl) {
        const modal = document.getElementById('invoiceReceiptModal');
        const iframe = document.getElementById('invoiceReceiptIframe');
        const loading = document.getElementById('invoiceReceiptLoading');
        const printButton = document.getElementById('invoiceReceiptPrintButton');

        modal.classList.remove('hidden');
        loading.classList.remove('hidden');
        printButton.disabled = true;
        iframe.dataset.loadingReceipt = '0';
        iframe.src = 'about:blank';

        requestAnimationFrame(() => {
            iframe.dataset.loadingReceipt = '1';
            iframe.src = previewUrl;
        });

        document.body.style.overflow = 'hidden';
    }

    function closeInvoiceReceiptModal() {
        const modal = document.getElementById('invoiceReceiptModal');
        const iframe = document.getElementById('invoiceReceiptIframe');
        const loading = document.getElementById('invoiceReceiptLoading');
        const printButton = document.getElementById('invoiceReceiptPrintButton');

        iframe.dataset.loadingReceipt = '0';
        iframe.src = 'about:blank';
        loading.classList.add('hidden');
        printButton.disabled = true;
        modal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    function printInvoiceReceiptPreview() {
        const iframe = document.getElementById('invoiceReceiptIframe');

        if (iframe?.contentWindow) {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const filterForm = document.getElementById('invoiceFilters');
        const filters = {
            date: document.getElementById('invoice-date-filter'),
            method: document.getElementById('invoice-method-filter'),
            status: document.getElementById('invoice-status-filter'),
            payment: document.getElementById('invoice-payment-filter'),
            category: document.getElementById('invoice-category-filter'),
            search: document.getElementById('invoice-search-filter'),
        };
        const rows = Array.from(document.querySelectorAll('[data-invoice-row]'));
        const emptyState = document.getElementById('invoice-empty-state');
        const clearButton = document.getElementById('invoice-clear-filters');
        const receiptIframe = document.getElementById('invoiceReceiptIframe');
        const receiptLoading = document.getElementById('invoiceReceiptLoading');
        const receiptPrintButton = document.getElementById('invoiceReceiptPrintButton');
        const listCount = document.getElementById('invoice-list-count');
        const paginationContainer = document.getElementById('invoice-pagination');
        const PAGE_SIZE = 10;
        let currentPage = 1;

        const renderInvoicePagination = (total) => {
            if (!paginationContainer) return;
            const lastPage = Math.max(1, Math.ceil(total / PAGE_SIZE));
            if (lastPage <= 1) {
                paginationContainer.innerHTML = '';
                return;
            }
            let html = `<div class="flex items-center justify-between bg-white px-5 py-3 rounded-2xl border border-slate-100 shadow-sm">
                <p class="text-xs text-slate-500 font-semibold">Showing ${((currentPage - 1) * PAGE_SIZE) + 1}–${Math.min(currentPage * PAGE_SIZE, total)} of <strong>${total}</strong></p>
                <div class="flex gap-1">`;
            html += `<button class="invoice-page-btn w-8 h-8 rounded-lg text-xs font-bold ${currentPage === 1 ? 'bg-slate-100 text-slate-300 cursor-not-allowed' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'}" data-page="${currentPage - 1}" ${currentPage === 1 ? 'disabled' : ''}>‹</button>`;
            for (let p = 1; p <= lastPage; p++) {
                html += `<button class="invoice-page-btn w-8 h-8 rounded-lg text-xs font-bold ${p === currentPage ? 'bg-blue-600 text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'}" data-page="${p}">${p}</button>`;
            }
            html += `<button class="invoice-page-btn w-8 h-8 rounded-lg text-xs font-bold ${currentPage === lastPage ? 'bg-slate-100 text-slate-300 cursor-not-allowed' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'}" data-page="${currentPage + 1}" ${currentPage === lastPage ? 'disabled' : ''}>›</button>`;
            html += '</div></div>';
            paginationContainer.innerHTML = html;
            paginationContainer.querySelectorAll('.invoice-page-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    if (btn.disabled) return;
                    currentPage = parseInt(btn.dataset.page, 10);
                    applyInvoiceFilters();
                });
            });
        };

        const applyInvoiceFilters = () => {
            const selectedDate = filters.date?.value || '';
            const selectedMethod = filters.method?.value || '';
            const selectedStatus = (filters.status?.value || '').trim().toLowerCase();
            const selectedPayment = filters.payment?.value || '';
            const selectedCategory = (filters.category?.value || '').trim().toLowerCase();
            const searchTerm = (filters.search?.value || '').trim().toLowerCase();
            const searchParts = searchTerm.split(/\s+/).filter(Boolean);
            const matchedRows = [];

            rows.forEach((row) => {
                const matchesDate = !selectedDate || row.dataset.invoiceDate === selectedDate;
                const matchesMethod = !selectedMethod || row.dataset.paymentMethod === selectedMethod;
                const matchesStatus = !selectedStatus || row.dataset.invoiceStatus === selectedStatus;
                const matchesPayment = !selectedPayment || row.dataset.paymentType === selectedPayment;
                const rowCategories = (row.dataset.invoiceCategories || '').split('|').filter(Boolean);
                const matchesCategory = !selectedCategory || rowCategories.includes(selectedCategory);
                const searchableText = row.dataset.invoiceSearch || '';
                const matchesSearch = searchParts.length === 0 || searchParts.every((term) => searchableText.includes(term));
                const isMatch = matchesDate && matchesMethod && matchesStatus && matchesPayment && matchesCategory && matchesSearch;

                if (isMatch) matchedRows.push(row);
            });

            const totalMatched = matchedRows.length;
            const lastPage = Math.max(1, Math.ceil(totalMatched / PAGE_SIZE));
            if (currentPage > lastPage) currentPage = lastPage;
            const start = (currentPage - 1) * PAGE_SIZE;
            const pageRows = new Set(matchedRows.slice(start, start + PAGE_SIZE));

            rows.forEach((row) => {
                row.classList.toggle('hidden', !pageRows.has(row));
            });

            emptyState?.classList.toggle('hidden', totalMatched > 0);
            if (listCount) listCount.textContent = totalMatched > 0 ? `${totalMatched} invoice${totalMatched === 1 ? '' : 's'}` : '';
            renderInvoicePagination(totalMatched);
            updateBulkActionState();
        };

        const selectAllInvoices = document.getElementById('selectAllInvoices');
        const bulkDeleteInvoicesBtn = document.getElementById('bulkDeleteInvoicesBtn');
        const selectedInvoiceCount = document.getElementById('selectedInvoiceCount');
        const bulkDeleteForm = document.getElementById('bulkDeleteForm');

        function getVisibleInvoiceCheckboxes() {
            return rows
                .filter(row => !row.classList.contains('hidden'))
                .map(row => row.querySelector('.invoice-checkbox'))
                .filter(Boolean);
        }

        function getSelectedInvoiceIds() {
            const checkboxes = Array.from(document.querySelectorAll('.invoice-checkbox:checked'));
            return checkboxes.map(cb => cb.value);
        }

        function updateBulkActionState() {
            const selectedIds = getSelectedInvoiceIds();
            const visibleCheckboxes = getVisibleInvoiceCheckboxes();
            const visibleCount = visibleCheckboxes.length;
            const visibleCheckedCount = visibleCheckboxes.filter(cb => cb.checked).length;

            if (selectedInvoiceCount) {
                selectedInvoiceCount.textContent = selectedIds.length;
            }
            if (bulkDeleteInvoicesBtn) {
                bulkDeleteInvoicesBtn.disabled = selectedIds.length === 0;
            }

            if (selectAllInvoices) {
                const allSelected = visibleCount > 0 && visibleCheckedCount === visibleCount;
                selectAllInvoices.checked = allSelected;
                selectAllInvoices.indeterminate = visibleCheckedCount > 0 && !allSelected;
            }
        }

        selectAllInvoices?.addEventListener('change', function() {
            const visibleCheckboxes = getVisibleInvoiceCheckboxes();
            visibleCheckboxes.forEach(cb => {
                cb.checked = selectAllInvoices.checked;
            });
            updateBulkActionState();
        });

        document.addEventListener('change', function(e) {
            if (e.target && e.target.classList.contains('invoice-checkbox')) {
                updateBulkActionState();
            }
        });

        bulkDeleteInvoicesBtn?.addEventListener('click', function() {
            const selectedIds = getSelectedInvoiceIds();
            if (selectedIds.length === 0) return;

            if (!confirm(`Delete ${selectedIds.length} selected invoice(s)? This action cannot be undone.`)) {
                return;
            }

            bulkDeleteForm.querySelectorAll('[data-bulk-invoice-id]').forEach(input => input.remove());
            selectedIds.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = id;
                input.dataset.bulkInvoiceId = 'true';
                bulkDeleteForm.appendChild(input);
            });

            bulkDeleteInvoicesBtn.disabled = true;
            bulkDeleteForm.submit();
        });

        filterForm?.addEventListener('submit', (event) => {
            event.preventDefault();
            currentPage = 1;
            applyInvoiceFilters();
        });

        const onFilterChange = () => { currentPage = 1; applyInvoiceFilters(); };
        Object.values(filters).forEach((field) => {
            field?.addEventListener('input', onFilterChange);
            field?.addEventListener('change', onFilterChange);
        });

        clearButton?.addEventListener('click', () => {
            Object.values(filters).forEach((field) => {
                if (field) {
                    field.value = '';
                }
            });
            currentPage = 1;
            applyInvoiceFilters();
        });

        applyInvoiceFilters();

        receiptIframe?.addEventListener('load', () => {
            if (receiptIframe.dataset.loadingReceipt === '1') {
                receiptLoading?.classList.add('hidden');
                if (receiptPrintButton) {
                    receiptPrintButton.disabled = false;
                }
                receiptIframe.dataset.loadingReceipt = '0';
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeInvoiceReceiptModal();
            }
        });
    });
</script>
@endpush
