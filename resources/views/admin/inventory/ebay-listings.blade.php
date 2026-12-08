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
                    $qty = (int) ($item['quantity'] ?? 0);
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
                                @if($qty === 0)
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

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const ebayItems = @json($items);
    const ebaySeller = @json($seller);
    const syncSingleUrl = '{{ route("admin.inventory.sync-single-ebay") }}';
    const fetchEbayUrl = '{{ route("admin.inventory.fetch-ebay") }}';
    const matchQuantitiesUrl = '{{ route("admin.inventory.match-ebay-quantities") }}';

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
                    items: ebayItems.map(i => ({
                        itemId: i.itemId,
                        quantity: i.quantity,
                        inventory_id: i.inventory_id,
                        price: i.price,
                        title: i.title,
                    })),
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
