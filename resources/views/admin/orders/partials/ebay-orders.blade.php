{{-- eBay Orders tab: orders synced from eBay (same source as Reports > eBay Sales) --}}
@php
    $tz = config('app.timezone', 'America/Denver');
    $fulfillmentLabels = [
        'FULFILLED' => ['Shipped', 'bg-emerald-100 text-emerald-700'],
        'IN_PROGRESS' => ['In Progress', 'bg-amber-100 text-amber-700'],
        'NOT_STARTED' => ['Awaiting Shipment', 'bg-blue-100 text-blue-700'],
    ];
@endphp

{{-- Toolbar --}}
<div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm mb-6">
    <div class="flex flex-wrap items-end gap-2 mb-4">
        <div class="space-y-1">
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">From</label>
            <input type="date" id="ebaySyncStart" value="{{ now()->subDays(30)->format('Y-m-d') }}"
                class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-[12px] font-bold text-slate-600 outline-none">
        </div>
        <div class="space-y-1">
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">To</label>
            <input type="date" id="ebaySyncEnd" value="{{ now()->format('Y-m-d') }}"
                class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-[12px] font-bold text-slate-600 outline-none">
        </div>
        <button id="ebaySyncBtn" type="button" data-url="{{ route('admin.report.ebay-sales.sync') }}"
            class="bg-[#2563eb] hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl font-bold text-[12px] flex items-center shadow-lg shadow-blue-100 disabled:opacity-60">
            <i class="fas fa-sync-alt mr-2"></i> <span>Sync from eBay</span>
        </button>
        <a href="{{ route('admin.report.ebay-sales') }}"
            class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-2.5 rounded-xl font-bold text-[12px] flex items-center transition-all ml-auto">
            <i class="fas fa-chart-line mr-2 text-slate-400"></i> eBay Sales Report
        </a>
    </div>
    <div id="ebaySyncMessage" class="hidden mb-3 rounded-xl px-4 py-2.5 text-[12px] font-bold"></div>

    <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-slate-50">
        <div class="relative flex-1">
            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" id="ebaySearchInput" value="{{ request('search') }}" placeholder="Search eBay order #, buyer, item title, SKU..."
                class="w-full pl-11 pr-4 py-2.5 bg-slate-50 border-none rounded-xl text-sm focus:ring-2 focus:ring-blue-500/10 outline-none">
        </div>
        <select id="ebayStatusFilter"
            class="bg-slate-50 border-none rounded-xl px-4 py-2.5 text-sm font-bold text-slate-600 outline-none min-w-[180px]">
            <option value="">All Statuses</option>
            <option value="NOT_STARTED" {{ request('ebay_status') === 'NOT_STARTED' ? 'selected' : '' }}>Awaiting Shipment</option>
            <option value="IN_PROGRESS" {{ request('ebay_status') === 'IN_PROGRESS' ? 'selected' : '' }}>In Progress</option>
            <option value="FULFILLED" {{ request('ebay_status') === 'FULFILLED' ? 'selected' : '' }}>Shipped</option>
            <option value="cancelled" {{ request('ebay_status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
        </select>
        <button onclick="window.location.href='{{ route('admin.orders.index', ['source' => 'ebay']) }}'"
            class="p-2.5 bg-slate-100 text-slate-500 rounded-xl hover:bg-slate-200">
            <i class="fas fa-redo-alt"></i>
        </button>
    </div>
</div>

<div class="flex justify-end mb-4">
    <span class="text-[11px] font-black uppercase tracking-widest text-slate-400">{{ $ebayOrders->total() }} eBay order{{ $ebayOrders->total() === 1 ? '' : 's' }}</span>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    @forelse($ebayOrders as $ebayOrder)
        @php
            $raw = is_array($ebayOrder->raw_data) ? $ebayOrder->raw_data : [];
            $shipTo = $raw['fulfillmentStartInstructions'][0]['shippingStep']['shipTo'] ?? [];
            $buyerName = trim((string) ($shipTo['fullName'] ?? ($raw['buyer']['buyerRegistrationAddress']['fullName'] ?? '')));
            $buyerPhone = $shipTo['primaryPhone']['phoneNumber'] ?? null;
            $buyerEmail = $shipTo['email'] ?? ($raw['buyer']['buyerRegistrationAddress']['email'] ?? null);
            $soldAt = !empty($raw['creationDate'])
                ? \Carbon\Carbon::parse($raw['creationDate'])->setTimezone($tz)
                : ($ebayOrder->ebay_created_at ? $ebayOrder->ebay_created_at->copy()->setTimezone($tz) : $ebayOrder->created_at);
            $isCancelled = in_array(strtoupper((string) $ebayOrder->cancel_state), ['CANCELED', 'CANCELLED'], true);
            [$fulfillLabel, $fulfillClass] = $isCancelled
                ? ['Cancelled', 'bg-red-100 text-red-700']
                : ($fulfillmentLabels[strtoupper((string) $ebayOrder->order_fulfillment_status)] ?? [str_replace('_', ' ', (string) ($ebayOrder->order_fulfillment_status ?: 'Unknown')), 'bg-slate-100 text-slate-600']);
            $paid = strtoupper((string) $ebayOrder->order_payment_status) === 'PAID';
            $accent = $isCancelled
                ? 'border-red-300 bg-red-50/40 ring-1 ring-red-100/30'
                : (strtoupper((string) $ebayOrder->order_fulfillment_status) === 'FULFILLED'
                    ? 'border-emerald-300 bg-emerald-50/40 ring-1 ring-emerald-100/30'
                    : 'border-slate-200 bg-white hover:border-slate-300');

            $photos = [];
            foreach ($ebayOrder->lineItems as $li) {
                $paths = $li->inventory?->photos_paths;
                if (is_string($paths)) $paths = json_decode($paths, true);
                if (!empty($paths) && is_array($paths)) {
                    $photos[] = ['url' => \App\Models\OrderItem::formatPhotoUrl((string) reset($paths)), 'title' => $li->title];
                }
            }
            $qty = $ebayOrder->lineItems->sum('quantity_purchased');
        @endphp
        <div class="flex h-full flex-col rounded-2xl border p-5 shadow-sm transition-all duration-300 hover:shadow-md {{ $accent }}">
            <div class="flex items-start justify-between gap-3">
                <div class="flex min-w-0 items-center gap-2">
                    <span class="inline-flex shrink-0 items-center rounded-lg bg-[#0064d2] px-2 py-0.5 text-[10px] font-black uppercase tracking-wide text-white">eBay</span>
                    <span class="inline-flex min-w-0 items-center rounded-lg border border-slate-300 bg-slate-900 px-2.5 py-0.5 text-xs font-black tracking-wide text-white"><span class="truncate">#{{ $ebayOrder->ebay_order_id }}</span></span>
                </div>
                <span class="shrink-0 rounded-lg px-3 py-1.5 text-[10px] font-black uppercase {{ $fulfillClass }}">{{ $fulfillLabel }}</span>
            </div>

            <h3 class="mt-3 min-w-0 break-words text-base font-extrabold leading-snug tracking-tight text-slate-900 sm:text-lg">{{ $buyerName ?: ($ebayOrder->buyer_username ?: 'eBay Buyer') }}</h3>

            <div class="mt-2 flex flex-wrap items-center gap-2">
                @if($ebayOrder->buyer_username)
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400"><i class="fa-solid fa-user text-[10px]"></i> {{ $ebayOrder->buyer_username }}</span>
                @endif
                @if($buyerPhone)
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400"><i class="fa-solid fa-phone text-[10px]"></i> {{ $buyerPhone }}</span>
                @endif
                @if($buyerEmail)
                    <span class="inline-flex min-w-0 items-center gap-1.5 text-xs font-semibold text-slate-400" title="{{ $buyerEmail }}"><i class="fa-solid fa-envelope text-[10px]"></i> <span class="truncate max-w-[180px]">{{ $buyerEmail }}</span></span>
                @endif
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400"><i class="fa-regular fa-clock text-[10px]"></i> {{ $soldAt ? $soldAt->format('M d, Y') : '-' }}</span>
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wide {{ $paid ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $paid ? 'Paid' : str_replace('_', ' ', (string) ($ebayOrder->order_payment_status ?: 'Unpaid')) }}</span>
            </div>

            <div class="mt-4">
                @if(count($photos) > 0)
                    <div class="flex w-full items-center justify-center gap-4 rounded-xl border border-slate-100 bg-slate-50/60 p-4">
                        <div class="flex items-center -space-x-4">
                            @foreach(array_slice($photos, 0, 4) as $pIdx => $photo)
                                <div class="relative overflow-hidden rounded-2xl ring-2 ring-white shadow-sm" style="z-index: {{ 10 - $pIdx }};">
                                    <img src="{{ $photo['url'] }}" alt="{{ $photo['title'] }}" class="h-20 w-20 object-cover bg-slate-100 sm:h-24 sm:w-24" onerror="this.src='{{ asset('images/placeholder.png') }}'">
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="flex h-28 items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/50 text-slate-400">
                        <div class="text-center">
                            <i class="far fa-image text-2xl mb-1 block"></i>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">No Images</span>
                        </div>
                    </div>
                @endif
            </div>

            <div class="mt-4 flex-1 space-y-3 border-t border-slate-100 pt-4">
                <div class="min-w-0">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Order Items</span>
                    <div class="mt-1 flex flex-col gap-1">
                        @forelse($ebayOrder->lineItems as $li)
                            <div class="flex items-center gap-1.5 text-sm font-semibold text-slate-800 leading-snug" title="{{ $li->title }}">
                                @if($ebayOrder->lineItems->count() > 1)
                                    <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-blue-100 text-[10px] font-bold text-blue-700">{{ $loop->iteration }}</span>
                                @endif
                                <span class="line-clamp-2 flex-1">{{ $li->title ?: 'eBay Item' }}</span>
                                <span class="shrink-0 text-xs font-bold text-slate-500">{{ (int) $li->quantity_purchased }} × ${{ number_format((float) $li->unit_price, 2) }}</span>
                            </div>
                        @empty
                            <span class="text-xs italic text-slate-400">No items</span>
                        @endforelse
                    </div>
                </div>

                <dl class="grid grid-cols-2 gap-3 text-xs font-semibold text-slate-500">
                    <div class="min-w-0">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Quantity</dt>
                        <dd class="mt-1"><span class="inline-flex items-center rounded-full bg-blue-100 px-3 py-0.5 font-bold text-blue-700">{{ $qty }}</span></dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total</dt>
                        <dd class="mt-1 text-[15px] font-black tracking-tight text-emerald-600">${{ number_format((float) $ebayOrder->total_amount, 2) }}</dd>
                    </div>
                </dl>
            </div>

            <div class="mt-4 flex items-center gap-2 border-t border-slate-100 pt-4">
                <a href="https://www.ebay.com/sh/ord/details?orderid={{ urlencode($ebayOrder->ebay_order_id) }}" target="_blank" rel="noopener" title="View on eBay"
                    class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 text-[11px] font-bold text-blue-600 transition-all hover:bg-blue-600 hover:text-white active:scale-95">
                    <i class="fas fa-external-link-alt text-[10px]"></i> eBay
                </a>
                @if($ebayOrder->localOrder)
                    <a href="{{ route('admin.orders.show', $ebayOrder->localOrder->id) }}" title="View linked store order"
                        class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-[11px] font-bold text-slate-600 transition-all hover:bg-slate-900 hover:text-white active:scale-95">
                        <i class="fas fa-eye text-[10px]"></i> Order #{{ $ebayOrder->localOrder->order_number }}
                    </a>
                @endif
                <span class="flex-1"></span>
                @if($ebayOrder->inventory_deducted)
                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-black uppercase text-emerald-700" title="Matched to inventory and stock deducted">Inventory Matched</span>
                @else
                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-black uppercase text-slate-500" title="{{ $ebayOrder->sync_notes }}">Not in Inventory</span>
                @endif
            </div>
        </div>
    @empty
        <div class="col-span-1 md:col-span-2 rounded-2xl border border-dashed border-slate-200 bg-white px-6 py-16 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-50 shadow-sm text-slate-400 border border-slate-100">
                <i class="fab fa-ebay text-2xl"></i>
            </div>
            <p class="mt-4 text-sm font-bold text-slate-800">No eBay orders found</p>
            <p class="mt-1 text-xs text-slate-400 font-medium">Click "Sync from eBay" to fetch orders, or adjust your search filters.</p>
        </div>
    @endforelse
</div>

<div class="mt-6">
    {{ $ebayOrders->links() }}
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('ebaySearchInput');
        const statusFilter = document.getElementById('ebayStatusFilter');
        const syncBtn = document.getElementById('ebaySyncBtn');
        const msg = document.getElementById('ebaySyncMessage');

        function applyFilters() {
            const url = new URL(window.location.href);
            url.searchParams.set('source', 'ebay');
            searchInput.value ? url.searchParams.set('search', searchInput.value) : url.searchParams.delete('search');
            statusFilter.value ? url.searchParams.set('ebay_status', statusFilter.value) : url.searchParams.delete('ebay_status');
            url.searchParams.delete('page');
            window.location.href = url.href;
        }
        searchInput.addEventListener('keypress', e => { if (e.key === 'Enter') applyFilters(); });
        statusFilter.addEventListener('change', applyFilters);

        function showMessage(text, ok) {
            msg.textContent = text;
            msg.className = 'mb-3 rounded-xl px-4 py-2.5 text-[12px] font-bold border ' +
                (ok ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-red-200 bg-red-50 text-red-700');
        }

        syncBtn.addEventListener('click', async function () {
            const label = syncBtn.querySelector('span');
            const icon = syncBtn.querySelector('i');
            syncBtn.disabled = true;
            label.textContent = 'Syncing...';
            icon.classList.add('fa-spin');
            try {
                const res = await fetch(syncBtn.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        start_date: document.getElementById('ebaySyncStart').value,
                        end_date: document.getElementById('ebaySyncEnd').value,
                    }),
                });
                const data = await res.json().catch(() => ({}));
                showMessage(data.message || (res.ok ? 'eBay orders synced.' : 'eBay sync failed.'), res.ok && data.success);
                if (res.ok && data.success) setTimeout(() => window.location.reload(), 900);
            } catch (e) {
                showMessage('eBay sync failed: ' + e.message, false);
            } finally {
                syncBtn.disabled = false;
                label.textContent = 'Sync from eBay';
                icon.classList.remove('fa-spin');
            }
        });
    });
</script>
