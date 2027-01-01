@extends('layouts.admin')

@section('content')
<div class="w-full px-3 sm:px-5 py-4 space-y-4">
    <!-- Top Header -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <a href="{{ route('admin.inventory.index') }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                <i class="fas fa-arrow-left"></i> Back to Inventory
            </a>
            <div class="w-10 h-10 rounded-xl bg-orange-500 text-white flex items-center justify-center shadow-sm">
                <i class="fas fa-store text-lg"></i>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-lg font-extrabold text-slate-800">eBay Listings</h1>
                    <span class="px-2.5 py-0.5 rounded-full bg-orange-100 text-orange-700 text-[11px] font-bold">
                        {{ $totalCount }} Listings
                    </span>
                    @if(!empty($seller))
                        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-bold">
                            Seller: <span id="ebay-seller-name">{{ $seller }}</span>
                        </span>
                    @endif
                    @if(!empty($environment))
                        <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold uppercase">
                            {{ $environment }}
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Browse active eBay seller listings, search by title or Item ID, and sync items into inventory.</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button id="match-quantities-btn" type="button" onclick="matchAllEbayQuantities()"
                class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition-all flex items-center gap-1.5">
                <i class="fas fa-sync-alt"></i> Match Quantities
            </button>
            <button id="sync-all-unsynced-btn" type="button" onclick="syncAllUnsyncedEbayItems()"
                class="px-3.5 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold shadow-sm transition-all flex items-center gap-1.5">
                <i class="fas fa-cloud-download-alt"></i> Sync All Unsynced
            </button>
            <a href="{{ route('admin.inventory.ebay-listings-page', array_filter(['refresh' => 1, 'search' => $search])) }}"
                class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors flex items-center gap-1.5"
                title="Refresh listings directly from eBay API">
                <i class="fas fa-redo"></i> Refresh API
            </a>
        </div>
    </div>

    <!-- Search & Stats Bar (Pure Server-Side GET Form) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.inventory.ebay-listings-page') }}" class="flex-1 min-w-[260px] flex items-center gap-2">
            <div class="relative flex-1">
                <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text" name="search" value="{{ $search }}"
                    placeholder="Search eBay listings by title, Item ID, category, or condition..."
                    class="w-full pl-9 pr-3 py-2 text-xs font-medium bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-400 focus:bg-white">
            </div>
            <button type="submit"
                class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition-colors">
                Search
            </button>
            @if(!empty($search))
                <a href="{{ route('admin.inventory.ebay-listings-page') }}"
                   class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold transition-colors">
                    Clear
                </a>
            @endif
        </form>

        <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
            <span class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700">
                TOTAL: <span id="stat-total">{{ $totalCount }}</span>
            </span>
            <span class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200">
                SYNCED: <span id="stat-synced">{{ $syncedCount }}</span>
            </span>
            <span class="px-3 py-1.5 rounded-lg bg-amber-50 text-amber-700 border border-amber-200">
                UNSYNCED: <span id="stat-unsynced">{{ $unsyncedCount }}</span>
            </span>
        </div>
    </div>

    @if(!empty($notice))
        <div class="rounded-xl bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 text-xs font-semibold flex items-center gap-2">
            <i class="fas fa-info-circle text-blue-500"></i>
            <span>{{ $notice }}</span>
        </div>
    @endif

    @if(!empty($errorMessage))
        <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-4 text-xs font-semibold flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <i class="fas fa-exclamation-triangle text-rose-500 text-base"></i>
                <span>{{ $errorMessage }}</span>
            </div>
            <a href="{{ route('admin.inventory.ebay-listings-page', ['refresh' => 1]) }}"
               class="px-3.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold">
                Try Again
            </a>
        </div>
    @endif

    <!-- Listings Grid -->
    @if(count($items) > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach($items as $item)
                @php
                    $isSynced = !empty($item['is_synced']);
                    $rawQty = $item['quantity'] ?? null;
                    $qty = ($rawQty !== null && is_numeric($rawQty)) ? max(0, (int) $rawQty) : null;
                    $price = number_format((float) ($item['price'] ?? 0), 2);
                    $itemId = $item['itemId'] ?? '';
                @endphp
                <div id="ebay-card-{{ $itemId }}"
                     class="rounded-2xl border {{ $isSynced ? 'border-emerald-200 bg-emerald-50/20' : 'border-slate-200 bg-white' }} p-4 shadow-sm flex flex-col justify-between gap-3 transition-all">
                    <div class="flex gap-3.5">
                        <div class="w-20 h-20 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                            @if(!empty($item['image_url']))
                                @php
                                    $thumbUrl = preg_replace('/\/s-l\d+\.(jpg|jpeg|png|webp)/i', '/s-l225.$1', $item['image_url']);
                                @endphp
                                <img src="{{ $thumbUrl }}" alt="{{ $item['title'] ?? 'eBay Item' }}"
                                     width="80" height="80" loading="lazy" decoding="async" class="w-full h-full object-cover">
                            @else
                                <i class="fas fa-image text-slate-300 text-xl"></i>
                            @endif
                        </div>

                        <div class="flex-1 min-w-0 space-y-1">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-xs font-extrabold text-slate-800 line-clamp-2 leading-snug" title="{{ $item['title'] ?? '' }}">
                                    {{ $item['title'] ?? 'Untitled Listing' }}
                                </h3>
                                <span class="text-xs font-black text-orange-600 shrink-0">${{ $price }}</span>
                            </div>

                            <div class="text-[11px] text-slate-500 font-semibold flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                <span>ID: {{ $itemId }}</span>
                                @if(!empty($item['category']))
                                    <span>&bull; {{ $item['category'] }}</span>
                                @endif
                            </div>

                            <div class="text-[11px] font-bold text-slate-600 qty-condition-line">
                                Qty:
                                @if($qty === null)
                                    <span class="text-slate-400 font-bold">N/A</span>
                                @elseif($qty === 0)
                                    <span class="text-rose-600 font-extrabold">0 (Out of stock)</span>
                                @else
                                    <span class="text-slate-800 font-black">{{ $qty }}</span>
                                @endif
                                | {{ $item['condition'] ?? 'Used' }}
                            </div>

                            @if(!empty($item['formatted_date']))
                                <div class="text-[10px] text-slate-400 font-medium">
                                    Listed: {{ $item['formatted_date'] }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            @if(!empty($item['itemWebUrl']))
                                <a href="{{ $item['itemWebUrl'] }}" target="_blank" rel="noopener"
                                   class="text-[11px] font-bold text-indigo-600 hover:text-indigo-800 flex items-center gap-1">
                                    <i class="fas fa-external-link-alt text-[10px]"></i> View on eBay
                                </a>
                            @endif
                        </div>

                        <button id="sync-btn-{{ $itemId }}" type="button"
                                onclick="syncSingleEbayItem('{{ $itemId }}')"
                                class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold transition-all shadow-sm flex items-center gap-1.5 {{ $isSynced ? 'bg-slate-100 hover:bg-slate-200 text-emerald-700 border border-emerald-200' : 'bg-orange-500 hover:bg-orange-600 text-white' }}">
                            @if($isSynced)
                                <i class="fas fa-check-circle text-emerald-600"></i> Re-sync
                            @else
                                <i class="fas fa-plus-circle"></i> Sync to Inventory
                            @endif
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        @if(isset($paginator) && $paginator->hasPages())
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs font-semibold text-slate-600">
                    Showing <span class="font-bold text-slate-800">{{ $paginator->firstItem() }}</span>
                    to <span class="font-bold text-slate-800">{{ $paginator->lastItem() }}</span>
                    of <span class="font-bold text-slate-800">{{ $paginator->total() }}</span> listings (50 per page)
                </div>
                <div>
                    {{ $paginator->links() }}
                </div>
            </div>
        @endif
    @elseif(empty($errorMessage))
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-2">
            <i class="fas fa-box-open text-3xl text-slate-300"></i>
            <p class="text-sm font-bold text-slate-700">No eBay listings found</p>
            <p class="text-xs text-slate-500">
                @if(!empty($search))
                    Try clearing your search filter or refreshing from the eBay API.
                @else
                    Click "Refresh API" to fetch the latest active listings from your eBay seller account.
                @endif
            </p>
        </div>
    @endif
</div>

<!-- Synced Item Quick Modal -->
<div id="synced-item-modal" class="hidden fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" onclick="if (event.target === this) closeSyncedItemModal()">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-hidden flex flex-col">
        <!-- Modal Header -->
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3 bg-slate-50/70">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                    <i class="fas fa-check-circle text-base"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-sm font-extrabold text-slate-900">Item Synced to Inventory</h2>
                        <span id="sim-inv-badge" class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-black">INV #—</span>
                    </div>
                    <p id="sim-ebay-id" class="text-[11px] font-semibold text-slate-500 truncate"></p>
                </div>
            </div>
            <button type="button" onclick="closeSyncedItemModal()" class="w-8 h-8 rounded-lg hover:bg-slate-200 text-slate-500 flex items-center justify-center transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Modal Body -->
        <div class="p-5 space-y-4 overflow-y-auto">
            <!-- Feedback Alert -->
            <div id="sim-alert" class="hidden rounded-xl px-3.5 py-2.5 text-xs font-bold border"></div>

            <!-- Only the synced item summary -->
            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 flex gap-4">
                <div class="w-20 h-20 rounded-xl bg-white border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                    <img id="sim-image" src="" alt="" class="w-full h-full object-cover hidden">
                    <i id="sim-image-placeholder" class="fas fa-image text-slate-300 text-2xl"></i>
                </div>
                <div class="flex-1 min-w-0 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <h3 id="sim-title" class="text-sm font-extrabold text-slate-900 leading-snug"></h3>
                        <span id="sim-price" class="text-sm font-black text-emerald-700 shrink-0">$0.00</span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px]">
                        <div>
                            <span class="block text-[9px] font-bold uppercase text-slate-400">Qty</span>
                            <span id="sim-qty" class="font-extrabold text-slate-800">0</span>
                        </div>
                        <div>
                            <span class="block text-[9px] font-bold uppercase text-slate-400">Condition</span>
                            <span id="sim-condition" class="font-bold text-slate-700">—</span>
                        </div>
                        <div>
                            <span class="block text-[9px] font-bold uppercase text-slate-400">Put Away</span>
                            <span id="sim-location" class="font-bold text-slate-700">—</span>
                        </div>
                        <div>
                            <span class="block text-[9px] font-bold uppercase text-slate-400">Serial</span>
                            <span id="sim-serial" class="font-bold text-slate-700">—</span>
                        </div>
                    </div>
                    <div class="text-[11px] text-slate-500 font-semibold flex flex-wrap gap-x-3 gap-y-1">
                        <span>Category: <strong id="sim-category" class="text-slate-700">—</strong></span>
                        <span>Parcel: <strong id="sim-parcel" class="text-slate-700">—</strong></span>
                    </div>
                </div>
            </div>

            <!-- Link Refurb / E-commerce Product -->
            <div class="rounded-xl border border-indigo-100 bg-indigo-50/40 p-4 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <label for="sim-refurb-search" class="text-[11px] font-black uppercase tracking-wider text-indigo-800 flex items-center gap-1.5">
                        <i class="fas fa-link"></i> Link Refurb / E-commerce Product
                    </label>
                    <button id="sim-unlink-btn" type="button" onclick="unlinkRefurbFromSyncedModal()" class="hidden text-[11px] font-bold text-rose-600 hover:underline">
                        Unlink
                    </button>
                </div>

                <div id="sim-linked-badge" class="hidden rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2 text-xs font-bold text-emerald-800 flex items-center justify-between gap-2">
                    <span id="sim-linked-text"></span>
                    <i class="fas fa-check-circle text-emerald-600"></i>
                </div>

                <input type="text" id="sim-refurb-search" autocomplete="off"
                    placeholder="Enter Refurb/E-commerce REF # (e.g. 123)..."
                    class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-400">
                <div id="sim-refurb-results" class="hidden rounded-xl border border-slate-200 bg-white divide-y divide-slate-100 max-h-48 overflow-y-auto shadow-sm"></div>
            </div>

            <!-- Sync to Store -->
            <div class="rounded-xl border border-slate-200 bg-white p-4 flex flex-wrap items-center justify-between gap-3">
                <div class="space-y-0.5 min-w-0">
                    <p class="text-xs font-extrabold text-slate-800">Storefront Sync</p>
                    <p id="sim-store-status" class="text-[11px] font-semibold text-slate-500">Not synced to store yet.</p>
                    <a id="sim-store-url" href="#" target="_blank" rel="noopener" class="hidden text-[11px] font-bold text-blue-600 hover:underline break-all"></a>
                </div>
                <button id="sim-sync-store-btn" type="button" onclick="syncModalItemToStore()"
                    class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold shadow-sm transition-all flex items-center gap-1.5 shrink-0">
                    <i class="fas fa-sync-alt"></i> Sync to Store
                </button>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <a id="sim-view-link" href="#" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-bold transition-colors flex items-center gap-1.5">
                    <i class="fas fa-eye"></i> View in Inventory
                </a>
                <a id="sim-edit-link" href="#" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-bold transition-colors flex items-center gap-1.5">
                    <i class="fas fa-pen"></i> Edit Item
                </a>
            </div>
            <button type="button" onclick="closeSyncedItemModal()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition-colors">
                Close
            </button>
        </div>
    </div>
</div>

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const ebayItems = @json($items);
    const ebaySeller = @json($seller);
    const syncSingleUrl = '{{ route("admin.inventory.sync-single-ebay") }}';
    const fetchEbayUrl = '{{ route("admin.inventory.fetch-ebay") }}';
    const matchQuantitiesUrl = '{{ route("admin.inventory.match-ebay-quantities") }}';
    const inventoryBaseUrl = '{{ url("admin/inventory") }}';
    const searchEbayItemsUrl = '{{ route("admin.inventory.search-ebay-items") }}';

    let currentSyncedItem = null;
    let simSearchResults = {};
    let simSearchTimer = null;

    function simEscape(val) {
        return String(val ?? '').replace(/[&<>"']/g, (ch) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        }[ch]));
    }

    function showSimAlert(message, type = 'success') {
        const el = document.getElementById('sim-alert');
        if (!el) return;
        el.textContent = message;
        el.className = 'rounded-xl px-3.5 py-2.5 text-xs font-bold border ' + (
            type === 'error'
                ? 'bg-rose-50 border-rose-200 text-rose-700'
                : 'bg-emerald-50 border-emerald-200 text-emerald-700'
        );
    }

    function clearSimAlert() {
        const el = document.getElementById('sim-alert');
        if (el) el.className = 'hidden rounded-xl px-3.5 py-2.5 text-xs font-bold border';
    }

    function renderSyncedItemModal(inv) {
        if (!inv) return;
        currentSyncedItem = inv;

        document.getElementById('sim-inv-badge').textContent = `INV #${inv.id}`;
        document.getElementById('sim-ebay-id').textContent = inv.barcode ? `eBay Item ID: ${inv.barcode}` : '';
        document.getElementById('sim-title').textContent = inv.name || 'Untitled Item';
        document.getElementById('sim-price').textContent = '$' + Number(inv.price || 0).toFixed(2);
        document.getElementById('sim-qty').textContent = inv.quantity ?? 0;
        document.getElementById('sim-condition').textContent = inv.condition_status || '—';
        document.getElementById('sim-location').textContent = inv.put_away_location || '—';
        document.getElementById('sim-serial').textContent = inv.serial_number || '—';
        const catParts = [inv.category, inv.sub_category, inv.sub_sub_category].map(simClean).filter(Boolean);
        document.getElementById('sim-category').textContent = catParts.length ? catParts.join(' / ') : '—';

        const l = inv.parcel_length, w = inv.parcel_width, h = inv.parcel_height, wt = inv.parcel_weight;
        const parcelText = (l && w && h)
            ? `${l}×${w}×${h} in${wt ? ` / ${wt} lb` : ''}`
            : (wt ? `${wt} lb` : 'Not set');
        document.getElementById('sim-parcel').textContent = parcelText;

        const imgEl = document.getElementById('sim-image');
        const imgPh = document.getElementById('sim-image-placeholder');
        if (inv.image_url) {
            imgEl.src = inv.image_url;
            imgEl.classList.remove('hidden');
            imgPh.classList.add('hidden');
        } else {
            imgEl.src = '';
            imgEl.classList.add('hidden');
            imgPh.classList.remove('hidden');
        }

        const linkedBadge = document.getElementById('sim-linked-badge');
        const linkedText = document.getElementById('sim-linked-text');
        const unlinkBtn = document.getElementById('sim-unlink-btn');
        if (inv.lot_info && inv.lot_info.trim() !== '') {
            linkedText.textContent = `Linked: ${inv.lot_info}`;
            linkedBadge.classList.remove('hidden');
            unlinkBtn.classList.remove('hidden');
        } else {
            linkedBadge.classList.add('hidden');
            unlinkBtn.classList.add('hidden');
        }

        const storeStatus = document.getElementById('sim-store-status');
        const storeUrl = document.getElementById('sim-store-url');
        const syncBtn = document.getElementById('sim-sync-store-btn');
        if (inv.sync_status === 1 && inv.store_product_url) {
            storeStatus.textContent = 'Synced to Denver Discount Computers store.';
            storeUrl.textContent = inv.store_product_url;
            storeUrl.href = inv.store_product_url;
            storeUrl.classList.remove('hidden');
            syncBtn.className = 'px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm transition-all flex items-center gap-1.5 shrink-0';
            syncBtn.innerHTML = '<i class="fas fa-check-circle"></i> Re-sync to Store';
        } else {
            storeStatus.textContent = 'Not synced to store yet.';
            storeUrl.classList.add('hidden');
            syncBtn.className = 'px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold shadow-sm transition-all flex items-center gap-1.5 shrink-0';
            syncBtn.innerHTML = '<i class="fas fa-sync-alt"></i> Sync to Store';
        }

        document.getElementById('sim-view-link').href = `${inventoryBaseUrl}/${inv.id}`;
        document.getElementById('sim-edit-link').href = `${inventoryBaseUrl}/${inv.id}/edit`;
    }

    function openSyncedItemModal(inv, message = '') {
        clearSimAlert();
        document.getElementById('sim-refurb-search').value = '';
        const resultsEl = document.getElementById('sim-refurb-results');
        resultsEl.innerHTML = '';
        resultsEl.classList.add('hidden');

        renderSyncedItemModal(inv);
        if (message) showSimAlert(message, 'success');

        document.getElementById('synced-item-modal').classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeSyncedItemModal() {
        document.getElementById('synced-item-modal').classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function simClean(val) {
        if (val === null || val === undefined) return '';
        const str = String(val).trim();
        if (str === '' || str.toLowerCase() === 'undefined' || str.toLowerCase() === 'null') return '';
        return str;
    }

    function simCleanUrl(val) {
        const str = simClean(val);
        return /^https?:\/\//i.test(str) ? str : '';
    }

    function simCleanNum(val) {
        const str = simClean(val);
        if (str === '') return '';
        const num = Number(str);
        return Number.isFinite(num) && num >= 0 ? num : '';
    }

    async function linkRefurbToSyncedModal(refurbItem) {
        if (!currentSyncedItem || !refurbItem) return;
        const lotInfo = `Refurb/E-commerce Product #${refurbItem.id}`;

        const payload = {
            name: simClean(currentSyncedItem.name) || simClean(refurbItem.name) || 'eBay Item',
            barcode: simClean(currentSyncedItem.barcode) || simClean(refurbItem.barcode),
            quantity: Number(currentSyncedItem.quantity ?? 1),
            category: simClean(refurbItem.category) || simClean(currentSyncedItem.category) || 'General',
            sub_category: simClean(refurbItem.sub_category),
            sub_sub_category: simClean(refurbItem.sub_sub_category),
            category_id: simCleanNum(refurbItem.category_id) !== '' ? simCleanNum(refurbItem.category_id) : null,
            sub_category_id: simCleanNum(refurbItem.sub_category_id) !== '' ? simCleanNum(refurbItem.sub_category_id) : null,
            sub_sub_category_id: simCleanNum(refurbItem.sub_sub_category_id) !== '' ? simCleanNum(refurbItem.sub_sub_category_id) : null,
            lot_info: lotInfo,
            pallet_number: simClean(refurbItem.barcode) || simClean(currentSyncedItem.pallet_number),
            serial_number: simClean(refurbItem.serial_number) || simClean(currentSyncedItem.serial_number),
            put_away_location: simClean(refurbItem.location) || simClean(currentSyncedItem.put_away_location),
            ebay_link: simCleanUrl(refurbItem.ebay_link) || simCleanUrl(currentSyncedItem.ebay_link),
            website_link: simCleanUrl(refurbItem.website_link) || simCleanUrl(currentSyncedItem.website_link),
            social_media_1: simCleanUrl(refurbItem.social_media_1),
            social_media_2: simCleanUrl(refurbItem.social_media_2),
            social_media_3: simCleanUrl(refurbItem.social_media_3),
            parcel_length: simCleanNum(refurbItem.parcel_length) !== '' ? simCleanNum(refurbItem.parcel_length) : simCleanNum(currentSyncedItem.parcel_length),
            parcel_width: simCleanNum(refurbItem.parcel_width) !== '' ? simCleanNum(refurbItem.parcel_width) : simCleanNum(currentSyncedItem.parcel_width),
            parcel_height: simCleanNum(refurbItem.parcel_height) !== '' ? simCleanNum(refurbItem.parcel_height) : simCleanNum(currentSyncedItem.parcel_height),
            parcel_weight: simCleanNum(refurbItem.parcel_weight) !== '' ? simCleanNum(refurbItem.parcel_weight) : simCleanNum(currentSyncedItem.parcel_weight),
            customer_email: simClean(refurbItem.client_email),
            customer_phone: simClean(refurbItem.client_phone),
        };

        try {
            const res = await fetch(`${inventoryBaseUrl}/${currentSyncedItem.id}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                const validationMsg = data?.errors
                    ? Object.values(data.errors).flat().join(' ')
                    : '';
                throw new Error(validationMsg || data.message || 'Failed to link refurb product.');
            }

            currentSyncedItem.lot_info = lotInfo;
            if (payload.pallet_number) currentSyncedItem.pallet_number = payload.pallet_number;
            currentSyncedItem.category = payload.category;
            currentSyncedItem.sub_category = payload.sub_category;
            currentSyncedItem.sub_sub_category = payload.sub_sub_category;
            currentSyncedItem.category_id = payload.category_id;
            currentSyncedItem.sub_category_id = payload.sub_category_id;
            currentSyncedItem.sub_sub_category_id = payload.sub_sub_category_id;
            currentSyncedItem.serial_number = payload.serial_number;
            if (payload.put_away_location) currentSyncedItem.put_away_location = payload.put_away_location;
            if (payload.ebay_link) currentSyncedItem.ebay_link = payload.ebay_link;
            if (payload.website_link) currentSyncedItem.website_link = payload.website_link;
            if (payload.parcel_length !== '') currentSyncedItem.parcel_length = payload.parcel_length;
            if (payload.parcel_width !== '') currentSyncedItem.parcel_width = payload.parcel_width;
            if (payload.parcel_height !== '') currentSyncedItem.parcel_height = payload.parcel_height;
            if (payload.parcel_weight !== '') currentSyncedItem.parcel_weight = payload.parcel_weight;

            renderSyncedItemModal(currentSyncedItem);
            document.getElementById('sim-refurb-search').value = '';
            const resultsEl = document.getElementById('sim-refurb-results');
            resultsEl.innerHTML = '';
            resultsEl.classList.add('hidden');
            showSimAlert(`Linked to ${lotInfo} and saved category, serial, location & dimensions!`, 'success');
        } catch (err) {
            showSimAlert(err.message || 'Failed to link refurb product.', 'error');
        }
    }

    async function unlinkRefurbFromSyncedModal() {
        if (!currentSyncedItem) return;
        try {
            const res = await fetch(`${inventoryBaseUrl}/${currentSyncedItem.id}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    name: currentSyncedItem.name,
                    barcode: currentSyncedItem.barcode || '',
                    quantity: currentSyncedItem.quantity ?? 1,
                    category: currentSyncedItem.category || 'General',
                    lot_info: '',
                }),
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Failed to unlink refurb product.');
            }
            currentSyncedItem.lot_info = '';
            renderSyncedItemModal(currentSyncedItem);
            showSimAlert('Unlinked refurb/e-commerce product.', 'success');
        } catch (err) {
            showSimAlert(err.message || 'Failed to unlink refurb product.', 'error');
        }
    }

    async function syncModalItemToStore() {
        if (!currentSyncedItem) return;
        const btn = document.getElementById('sim-sync-store-btn');
        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Syncing...';

        try {
            const res = await fetch(`${inventoryBaseUrl}/${currentSyncedItem.id}/sync`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Failed to sync to store.');
            }

            currentSyncedItem.sync_status = 1;
            currentSyncedItem.store_product_url = data.store_product_url || `https://denverdiscountcomputers.com/product/${currentSyncedItem.id}`;
            currentSyncedItem.website_link = currentSyncedItem.store_product_url;
            renderSyncedItemModal(currentSyncedItem);
            showSimAlert(data.message || 'Item synced to store successfully!', 'success');
        } catch (err) {
            showSimAlert(err.message || 'Failed to sync to store.', 'error');
        } finally {
            btn.disabled = false;
            if (currentSyncedItem.sync_status !== 1) {
                btn.innerHTML = originalHtml;
            }
        }
    }

    document.getElementById('sim-refurb-search')?.addEventListener('input', (e) => {
        const query = e.target.value.trim();
        const resultsEl = document.getElementById('sim-refurb-results');
        clearTimeout(simSearchTimer);

        if (!query || !currentSyncedItem) {
            resultsEl.innerHTML = '';
            resultsEl.classList.add('hidden');
            return;
        }

        simSearchTimer = setTimeout(async () => {
            try {
                const res = await fetch(`${searchEbayItemsUrl}?q=${encodeURIComponent(query)}&inventory_id=${currentSyncedItem.id}`, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                const items = data.items || [];
                if (!items.length) {
                    resultsEl.innerHTML = '<div class="p-3 text-xs text-slate-500 text-center">No matching Refurb/E-commerce items found (enter numeric REF #).</div>';
                    resultsEl.classList.remove('hidden');
                    return;
                }

                simSearchResults = {};
                items.forEach(it => { simSearchResults[it.id] = it; });

                resultsEl.innerHTML = items.map(it => `
                    <button type="button" data-ref-id="${simEscape(it.id)}" class="sim-ref-option w-full text-left px-3 py-2.5 hover:bg-indigo-50 transition-colors flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-xs font-extrabold text-slate-800 truncate">
                                <span class="inline-block bg-slate-900 text-white px-1.5 py-0.5 rounded text-[10px] mr-1.5">REF #${simEscape(it.id)}</span>
                                ${simEscape(it.name)}
                            </div>
                            <div class="text-[10px] font-semibold text-slate-500 mt-0.5 truncate">
                                Barcode: ${simEscape(it.barcode || '—')}${it.serial_number ? ` · Serial: ${simEscape(it.serial_number)}` : ''}${it.location ? ` · Loc: ${simEscape(it.location)}` : ''}
                            </div>
                        </div>
                        <span class="text-[10px] font-black uppercase text-indigo-600 shrink-0">${it.is_linked ? 'Linked' : 'Link'}</span>
                    </button>
                `).join('');
                resultsEl.classList.remove('hidden');

                resultsEl.querySelectorAll('.sim-ref-option').forEach(btn => {
                    btn.addEventListener('click', () => {
                        const chosen = simSearchResults[btn.getAttribute('data-ref-id')];
                        if (chosen) linkRefurbToSyncedModal(chosen);
                    });
                });
            } catch (err) {
                resultsEl.innerHTML = '<div class="p-3 text-xs text-rose-500 text-center">Search failed.</div>';
                resultsEl.classList.remove('hidden');
            }
        }, 250);
    });

    function updateStatsDisplay() {
        const synced = ebayItems.filter(i => i.is_synced).length;
        const total = ebayItems.length;
        const unsynced = total - synced;
        const sEl = document.getElementById('stat-synced');
        const uEl = document.getElementById('stat-unsynced');
        if (sEl) sEl.textContent = synced;
        if (uEl) uEl.textContent = unsynced;
    }

    async function syncSingleEbayItem(itemId) {
        const item = ebayItems.find(i => String(i.itemId) === String(itemId));
        if (!item) return;

        const btn = document.getElementById(`sync-btn-${itemId}`);
        const originalHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Syncing...';
        }

        try {
            const res = await fetch(syncSingleUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    itemId: item.itemId,
                    title: item.title,
                    price: item.price,
                    condition: item.condition,
                    category: item.category,
                    itemWebUrl: item.itemWebUrl,
                    image_url: item.image_url,
                    photo_urls: item.photo_urls,
                    quantity: item.quantity,
                    put_away_location: item.put_away_location,
                    dimensions: item.dimensions,
                    seller: item.seller || ebaySeller || '',
                }),
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || `Sync failed (${res.status})`);
            }

            item.is_synced = true;
            if (data.quantity !== undefined) item.quantity = data.quantity;

            const card = document.getElementById(`ebay-card-${itemId}`);
            if (card) {
                card.classList.remove('border-slate-200', 'bg-white');
                card.classList.add('border-emerald-200', 'bg-emerald-50/20');
            }
            if (btn) {
                btn.disabled = false;
                btn.className = 'px-3.5 py-1.5 rounded-xl text-xs font-extrabold transition-all shadow-sm flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-emerald-700 border border-emerald-200';
                btn.innerHTML = '<i class="fas fa-check-circle text-emerald-600"></i> Re-sync';
            }
            updateStatsDisplay();

            if (data.inventory) {
                openSyncedItemModal(data.inventory, data.message || 'Item synced to inventory successfully!');
            }
        } catch (err) {
            alert('Sync failed: ' + err.message);
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        }
    }

    async function syncAllUnsyncedEbayItems() {
        const btn = document.getElementById('sync-all-unsynced-btn');
        const originalHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Syncing All...';
        }

        try {
            const res = await fetch(fetchEbayUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    force_resync: false,
                    seller: ebaySeller || '',
                }),
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || `Sync all failed (${res.status})`);
            }

            alert(data.message || 'All unsynced eBay listings have been synced!');
            window.location.reload();
        } catch (err) {
            alert('Sync all failed: ' + err.message);
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        }
    }

    async function matchAllEbayQuantities() {
        const btn = document.getElementById('match-quantities-btn');
        const originalHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Matching...';
        }

        try {
            const res = await fetch(matchQuantitiesUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    seller: ebaySeller || '',
                    refresh: true,
                }),
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || `Match failed (${res.status})`);
            }

            alert(data.message || 'All synced product quantities have been updated to match eBay!');
            window.location.reload();
        } catch (err) {
            alert('Match quantities failed: ' + err.message);
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        }
    }
</script>
@endsection
