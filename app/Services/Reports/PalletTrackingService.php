<?php

namespace App\Services\Reports;

use App\Models\Order;
use App\Models\Pallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Full lifecycle tracking for a vendor pallet:
 * Processing Intake -> Item Intake (stream entries) -> Inventory -> Sales (store + eBay).
 *
 * Links used:
 *  - stream items      : pallet_id = pallet.id OR pallet_number = pallet.barcode (repair: pallet_info / item_barcode)
 *  - inventory items   : pallet_number / barcode = pallet barcode, OR barcode = one of the pallet's intake item
 *                        barcodes, OR lot_info = "Refurb/E-commerce Product #N" where product N carries one of those barcodes
 *  - store order lines : order_items.product_id = inventory.id. product_type is not a usable filter: every writer
 *                        stores the inventory id, but the storefront checkout labels its lines 'refurbishing'.
 *  - eBay order lines  : ebay_order_line_items.inventory_id = inventory.id
 * Store orders created by the eBay sync (payment_method = 'ebay') are skipped so eBay sales are not counted twice.
 */
class PalletTrackingService
{
    /** table => [label, processing bucket] */
    private const STREAMS = [
        'ecommerce_items' => ['Refurb/E-commerce', 'refurb'],
        'refurbishing_items' => ['Refurb/E-commerce', 'refurb'],
        'data_destruction_items' => ['NIST / Data', 'nist'],
        'it_assets_items' => ['IT Assets', 'it_assets'],
        'consignment_items' => ['Consignment', 'consignment'],
        'universal_waste_items' => ['E-Waste Recycling', 'ewaste'],
    ];

    private const ENTRY_PAGES = [
        'ecommerce_items' => 'Refurb/E-commerce Entries',
        'refurbishing_items' => 'Refurb/E-commerce Entries',
        'data_destruction_items' => 'Data Destruction Entries',
        'it_assets_items' => 'IT Assets Entries',
        'consignment_items' => 'Consignment Entries',
        'universal_waste_items' => 'Universal Waste Entries',
        'repair_entries' => 'Repair Entries',
    ];

    private array $columnCache = [];
    private ?array $linkableProducts = null;

    public function forPallet(Pallet $pallet): array
    {
        $intakeItems = $this->intakeItems($pallet);
        $processing = $this->processingBreakdown($pallet, $intakeItems);
        $inventory = $this->inventoryItems($this->linkKeys(collect([$pallet])));
        $sales = $this->salesForInventory(array_column($inventory, 'id'));

        // Attach sales totals to each inventory row
        $byInv = [];
        foreach ($sales as $s) {
            if ($s['cancelled']) continue;
            $id = $s['inventory_id'];
            $byInv[$id]['qty'] = ($byInv[$id]['qty'] ?? 0) + $s['quantity'];
            $byInv[$id]['revenue'] = ($byInv[$id]['revenue'] ?? 0) + $s['total'];
        }
        foreach ($inventory as &$inv) {
            $inv['sold_qty'] = (int) ($byInv[$inv['id']]['qty'] ?? 0);
            $inv['revenue'] = round((float) ($byInv[$inv['id']]['revenue'] ?? 0), 2);
            $inv['cost_of_sold'] = $inv['purchase_cost'] !== null ? round($inv['purchase_cost'] * $inv['sold_qty'], 2) : null;
            $inv['profit'] = $inv['cost_of_sold'] !== null ? round($inv['revenue'] - $inv['cost_of_sold'], 2) : null;
        }
        unset($inv);

        // Give each sale line its unit purchase cost for profit per line
        $costByInv = array_column($inventory, 'purchase_cost', 'id');
        foreach ($sales as &$s) {
            $unitCost = $costByInv[$s['inventory_id']] ?? null;
            $s['purchase_cost'] = $unitCost !== null ? round($unitCost * $s['quantity'], 2) : null;
            $s['profit'] = (!$s['cancelled'] && $unitCost !== null) ? round($s['total'] - $s['purchase_cost'], 2) : null;
        }
        unset($s);

        $activeSales = array_filter($sales, fn ($s) => !$s['cancelled']);
        $costKnown = array_filter($inventory, fn ($i) => $i['cost_of_sold'] !== null);

        $summary = [
            'pallet_qty' => $processing['total_quantity'],
            'pallet_weight' => $processing['total_weight'],
            'intake_qty' => array_sum(array_column($intakeItems, 'quantity')),
            'intake_rows' => count($intakeItems),
            'sent_to_inventory_qty' => array_sum(array_column($intakeItems, 'transferred_quantity')),
            'inventory_rows' => count($inventory),
            'inventory_stock_qty' => array_sum(array_column($inventory, 'quantity')),
            'inventory_value' => round(array_sum(array_map(fn ($i) => $i['price'] * $i['quantity'], $inventory)), 2),
            'sold_qty' => array_sum(array_column($activeSales, 'quantity')),
            'store_sales' => round(array_sum(array_map(fn ($s) => $s['channel'] === 'Store' ? $s['total'] : 0, $activeSales)), 2),
            'ebay_sales' => round(array_sum(array_map(fn ($s) => $s['channel'] === 'eBay' ? $s['total'] : 0, $activeSales)), 2),
            'revenue' => round(array_sum(array_column($activeSales, 'total')), 2),
            'cost_of_sold' => round(array_sum(array_column($costKnown, 'cost_of_sold')), 2),
            'profit' => round(array_sum(array_column($costKnown, 'profit')), 2),
            'cost_missing' => count($costKnown) < count(array_filter($inventory, fn ($i) => $i['sold_qty'] > 0)),
        ];

        return compact('processing', 'intakeItems', 'inventory', 'sales', 'summary');
    }

    /**
     * Light per-pallet totals for the vendor report table: barcode => [inventory_qty, sold_qty, revenue].
     */
    public function summariesForPallets($pallets): array
    {
        $out = [];
        $pallets = collect($pallets)->filter(fn ($p) => !empty($p->barcode_number));
        if ($pallets->isEmpty()) return $out;

        $inventory = $this->inventoryItems($this->linkKeys($pallets));
        $invToBarcode = [];
        foreach ($inventory as $inv) {
            $bc = $inv['pallet_barcode'];
            $invToBarcode[$inv['id']] = $bc;
            $out[$bc]['inventory_qty'] = ($out[$bc]['inventory_qty'] ?? 0) + $inv['quantity'];
        }

        foreach ($this->salesForInventory(array_keys($invToBarcode)) as $s) {
            if ($s['cancelled']) continue;
            $bc = $invToBarcode[$s['inventory_id']] ?? null;
            if (!$bc) continue;
            $out[$bc]['sold_qty'] = ($out[$bc]['sold_qty'] ?? 0) + $s['quantity'];
            $out[$bc]['revenue'] = round(($out[$bc]['revenue'] ?? 0) + $s['total'], 2);
        }

        return $out;
    }

    private function hasColumn(string $table, string $column): bool
    {
        if (!isset($this->columnCache[$table])) {
            $this->columnCache[$table] = Schema::hasTable($table) ? Schema::getColumnListing($table) : [];
        }
        return in_array($column, $this->columnCache[$table], true);
    }

    private function intakeItems(Pallet $pallet): array
    {
        $items = [];
        $barcode = $pallet->barcode_number;

        foreach (self::STREAMS as $table => [$label, $bucket]) {
            if (!Schema::hasTable($table)) continue;

            $cols = array_values(array_filter(
                ['id', 'name', 'brand', 'model', 'category', 'barcode', 'serial_number', 'condition', 'quantity', 'reuse_quantity', 'scrap_quantity', 'transferred_quantity', 'weight', 'estimated_value', 'status', 'created_at'],
                fn ($c) => $this->hasColumn($table, $c)
            ));

            $rows = DB::table($table)
                ->whereNull('deleted_at')
                ->where(function ($q) use ($pallet, $barcode) {
                    $q->where('pallet_id', $pallet->id);
                    if ($barcode) $q->orWhere('pallet_number', $barcode);
                })
                ->orderBy('id')
                ->get($cols);

            foreach ($rows as $r) {
                $qty = max(0, (int) ($r->quantity ?? 0));
                $reuse = max(0, (int) ($r->reuse_quantity ?? 0));
                $scrap = max(0, (int) ($r->scrap_quantity ?? 0));
                $transferred = max(0, (int) ($r->transferred_quantity ?? 0));
                $unit = (float) ($r->estimated_value ?? 0);
                $items[] = [
                    'table' => $table,
                    'id' => $r->id,
                    'stream' => $label,
                    'bucket' => $bucket,
                    'entry_page' => self::ENTRY_PAGES[$table],
                    'name' => $r->name ?: (trim(($r->brand ?? '') . ' ' . ($r->model ?? '')) ?: 'Unnamed Item'),
                    'brand_model' => trim(($r->brand ?? '') . ' ' . ($r->model ?? '')),
                    'category' => $r->category ?? '',
                    'barcode' => $r->barcode ?? '',
                    'serial' => $r->serial_number ?? '',
                    'condition' => $r->condition ?? '',
                    'quantity' => $qty,
                    'reuse_quantity' => $reuse,
                    'scrap_quantity' => $scrap,
                    'transferred_quantity' => $transferred,
                    'remaining_quantity' => max(0, $qty - $reuse - $scrap - $transferred),
                    'weight' => (float) ($r->weight ?? 0),
                    'unit_value' => $unit,
                    'total_value' => round($unit * $qty, 2),
                    'status' => $r->status ?? '',
                    'date' => $r->created_at ? date('M d, Y', strtotime($r->created_at)) : '',
                ];
            }
        }

        if (Schema::hasTable('repair_entries') && $barcode) {
            $rows = DB::table('repair_entries')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('pallet_info', $barcode)->orWhere('item_barcode', $barcode))
                ->orderBy('id')
                ->get(['id', 'device_type', 'brand_category', 'item_description', 'category', 'serial_number', 'item_barcode', 'quantity', 'transferred_quantity', 'price', 'cost_estimate', 'status', 'created_at']);

            foreach ($rows as $r) {
                $qty = max(0, (int) ($r->quantity ?? 1));
                $transferred = max(0, (int) ($r->transferred_quantity ?? 0));
                $unit = (float) ($r->price ?: $r->cost_estimate ?: 0);
                $items[] = [
                    'table' => 'repair_entries',
                    'id' => $r->id,
                    'stream' => 'Repair',
                    'bucket' => 'repair',
                    'entry_page' => self::ENTRY_PAGES['repair_entries'],
                    'name' => $r->item_description ?: ($r->device_type ?: 'Repair Item'),
                    'brand_model' => (string) ($r->brand_category ?? ''),
                    'category' => $r->category ?? '',
                    'barcode' => $r->item_barcode ?? '',
                    'serial' => $r->serial_number ?? '',
                    'condition' => '',
                    'quantity' => $qty,
                    'reuse_quantity' => 0,
                    'scrap_quantity' => 0,
                    'transferred_quantity' => $transferred,
                    'remaining_quantity' => max(0, $qty - $transferred),
                    'weight' => 0.0,
                    'unit_value' => $unit,
                    'total_value' => round($unit * $qty, 2),
                    'status' => $r->status ?? '',
                    'date' => $r->created_at ? date('M d, Y', strtotime($r->created_at)) : '',
                ];
            }
        }

        return $items;
    }

    /**
     * Same split as the Processing Intake page: pallet total -> streams, processing scrap counts as e-waste.
     */
    private function processingBreakdown(Pallet $pallet, array $intakeItems): array
    {
        $totalQty = max(0, (int) ($pallet->estimated_count ?? 0));
        $gross = (float) ($pallet->gross_weight ?? 0);
        $tare = (float) ($pallet->tare_weight ?? 0);
        $totalWeight = $gross > 0 ? max(0, $gross - $tare) : max(0, (float) ($pallet->net_weight ?? 0));

        $buckets = ['refurb' => [0, 0.0], 'nist' => [0, 0.0], 'it_assets' => [0, 0.0], 'consignment' => [0, 0.0], 'repair' => [0, 0.0], 'ewaste' => [0, 0.0]];
        foreach ($intakeItems as $it) {
            $buckets[$it['bucket']][0] += $it['quantity'];
            $buckets[$it['bucket']][1] += $it['weight'];
        }

        // Scrap recorded on the pallet during processing goes straight to e-waste recycling
        $processingScrapQty = max(0, (int) ($pallet->reuse_quantity ?? 0));
        $processingScrapWeight = max(0.0, (float) ($pallet->reuse_weight ?? 0));
        $buckets['ewaste'][0] += $processingScrapQty;
        $buckets['ewaste'][1] += $processingScrapWeight;

        $assignedQty = array_sum(array_column($buckets, 0));
        $assignedWeight = array_sum(array_column($buckets, 1));

        return [
            'total_quantity' => $totalQty,
            'total_weight' => round($totalWeight, 2),
            'remaining_quantity' => max(0, $totalQty - $assignedQty),
            'remaining_weight' => round(max(0, $totalWeight - $assignedWeight), 2),
            'rows' => [
                ['label' => 'Refurb/E-commerce', 'qty' => $buckets['refurb'][0], 'weight' => round($buckets['refurb'][1], 2), 'class' => 'text-purple-600'],
                ['label' => 'NIST / Data', 'qty' => $buckets['nist'][0], 'weight' => round($buckets['nist'][1], 2), 'class' => 'text-blue-600'],
                ['label' => 'IT Assets', 'qty' => $buckets['it_assets'][0], 'weight' => round($buckets['it_assets'][1], 2), 'class' => 'text-orange-600'],
                ['label' => 'Consignment', 'qty' => $buckets['consignment'][0], 'weight' => round($buckets['consignment'][1], 2), 'class' => 'text-teal-600'],
                ['label' => 'Repair', 'qty' => $buckets['repair'][0], 'weight' => round($buckets['repair'][1], 2), 'class' => 'text-rose-600'],
                ['label' => 'E-Waste Recycling', 'qty' => $buckets['ewaste'][0], 'weight' => round($buckets['ewaste'][1], 2), 'class' => 'text-amber-700'],
            ],
        ];
    }

    private static function cleanCode($v): string
    {
        $v = trim((string) $v);
        return in_array(strtolower($v), ['', 'undefined', 'null', 'n/a', '-'], true) ? '' : $v;
    }

    /**
     * For each pallet: its barcode, the barcodes of its intake items, and Refurb/E-commerce product numbers
     * carrying any of those barcodes. Returns ['pallet' => [code => palletBarcode], 'product' => [no => palletBarcode]].
     */
    private function linkKeys($pallets): array
    {
        $codeToPallet = [];
        $idToBarcode = [];
        foreach ($pallets as $p) {
            $codeToPallet[$p->barcode_number] = $p->barcode_number;
            $idToBarcode[$p->id] = $p->barcode_number;
        }
        $palletBarcodes = array_keys($codeToPallet);

        foreach (array_keys(self::STREAMS) as $table) {
            if (!Schema::hasTable($table)) continue;
            $rows = DB::table($table)
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->whereIn('pallet_id', array_keys($idToBarcode))->orWhereIn('pallet_number', $palletBarcodes))
                ->get(['barcode', 'pallet_id', 'pallet_number']);
            foreach ($rows as $r) {
                $code = self::cleanCode($r->barcode);
                $pb = in_array($r->pallet_number, $palletBarcodes, true) ? $r->pallet_number : ($idToBarcode[$r->pallet_id] ?? null);
                if ($code !== '' && $pb && !isset($codeToPallet[$code])) $codeToPallet[$code] = $pb;
            }
        }

        $productToPallet = [];
        foreach ($this->linkableProducts() as $prod) {
            $code = self::cleanCode($prod['barcode'] ?? '');
            if ($code !== '' && isset($codeToPallet[$code]) && !empty($prod['product_no'])) {
                $productToPallet[(string) $prod['product_no']] = $codeToPallet[$code];
            }
        }

        return ['pallet' => $codeToPallet, 'product' => $productToPallet, 'pallet_barcodes' => $palletBarcodes];
    }

    private function linkableProducts(): array
    {
        if ($this->linkableProducts === null) {
            try {
                $this->linkableProducts = app(\App\Http\Controllers\Admin\EbayProductController::class)->linkableProducts();
            } catch (\Throwable $e) {
                $this->linkableProducts = [];
            }
        }
        return $this->linkableProducts;
    }

    private function inventoryItems(array $links): array
    {
        $codes = array_keys($links['pallet']);
        $palletBarcodes = $links['pallet_barcodes'];
        $lotValues = array_map(fn ($no) => 'Refurb/E-commerce Product #' . $no, array_keys($links['product']));
        if (empty($codes) || !Schema::hasTable('inventories')) return [];

        $cols = array_values(array_filter(
            ['id', 'name', 'brand', 'model', 'brand_category', 'category', 'barcode', 'pallet_number', 'serial_number', 'intake_type', 'lot_info', 'quantity', 'price', 'estimated_value', 'purchase_cost', 'purchase_cost_percent', 'status', 'created_at'],
            fn ($c) => $this->hasColumn('inventories', $c)
        ));

        return DB::table('inventories')
            ->whereNull('deleted_at')
            ->where(function ($q) use ($palletBarcodes, $codes, $lotValues) {
                $q->whereIn('pallet_number', $palletBarcodes)->orWhereIn('barcode', $codes);
                if (!empty($lotValues)) $q->orWhereIn('lot_info', $lotValues);
            })
            ->orderBy('id')
            ->get($cols)
            ->map(function ($r) use ($links, $palletBarcodes) {
                $price = (float) ($r->price ?? 0) ?: (float) ($r->estimated_value ?? 0);
                $cost = isset($r->purchase_cost) && $r->purchase_cost !== null ? (float) $r->purchase_cost : null;
                $lot = (string) ($r->lot_info ?? '');
                $productNo = preg_match('/Product #(\d+)/', $lot, $m) ? $m[1] : '';
                $barcode = self::cleanCode($r->barcode ?? '');
                $palletNo = self::cleanCode($r->pallet_number ?? '');

                if ($palletNo !== '' && in_array($palletNo, $palletBarcodes, true)) {
                    [$palletBarcode, $linkedBy] = [$palletNo, 'Pallet #'];
                } elseif ($barcode !== '' && in_array($barcode, $palletBarcodes, true)) {
                    [$palletBarcode, $linkedBy] = [$barcode, 'Pallet barcode'];
                } elseif ($barcode !== '' && isset($links['pallet'][$barcode])) {
                    [$palletBarcode, $linkedBy] = [$links['pallet'][$barcode], 'Item barcode ' . $barcode];
                } else {
                    [$palletBarcode, $linkedBy] = [$links['product'][$productNo] ?? '', 'Linked REF #' . $productNo];
                }

                return [
                    'id' => (int) $r->id,
                    'name' => $r->name ?: 'Inventory Item',
                    'brand_model' => $r->brand_category ?: trim(($r->brand ?? '') . ' ' . ($r->model ?? '')),
                    'category' => $r->category ?? '',
                    'barcode' => $barcode,
                    'pallet_barcode' => $palletBarcode,
                    'linked_by' => $linkedBy,
                    'serial' => self::cleanCode($r->serial_number ?? ''),
                    'source' => $r->intake_type ?: '-',
                    'linked_product' => $productNo !== '' ? 'REF #' . $productNo : '',
                    'quantity' => max(0, (int) ($r->quantity ?? 0)),
                    'price' => $price,
                    'purchase_cost' => $cost,
                    'purchase_cost_percent' => isset($r->purchase_cost_percent) && $r->purchase_cost_percent !== null ? (float) $r->purchase_cost_percent : null,
                    'status' => $r->status ?? '',
                    'date' => $r->created_at ? date('M d, Y', strtotime($r->created_at)) : '',
                ];
            })
            ->all();
    }

    private function salesForInventory(array $inventoryIds): array
    {
        $inventoryIds = array_values(array_filter(array_unique($inventoryIds)));
        if (empty($inventoryIds)) return [];

        $tz = config('app.timezone', 'America/Denver');
        $sales = [];

        if (Schema::hasTable('order_items') && Schema::hasTable('orders')) {
            $rows = DB::table('order_items as oi')
                ->join('orders as o', 'o.id', '=', 'oi.order_id')
                ->whereNull('o.deleted_at')
                ->whereIn('oi.product_id', $inventoryIds)
                ->where(fn ($q) => $q->whereNull('o.payment_method')->orWhere('o.payment_method', '!=', 'ebay'))
                ->orderBy('o.created_at')
                ->get(['oi.product_id', 'oi.product_name', 'oi.quantity', 'oi.unit_price', 'oi.total_price', 'o.id as order_id', 'o.order_number', 'o.customer_name', 'o.status', 'o.payment_status', 'o.created_at']);

            foreach ($rows as $r) {
                $qty = max(1, (int) $r->quantity);
                $sales[] = [
                    'channel' => 'Store',
                    'inventory_id' => (int) $r->product_id,
                    'order_id' => (int) $r->order_id,
                    'order_ref' => '#' . $r->order_number,
                    'date' => $r->created_at ? \Carbon\Carbon::parse($r->created_at)->setTimezone($tz)->format('M d, Y') : '',
                    'customer' => $r->customer_name ?: '-',
                    'item' => $r->product_name ?: '-',
                    'quantity' => $qty,
                    'unit_price' => (float) $r->unit_price,
                    'total' => round((float) ($r->total_price ?: $r->unit_price * $qty), 2),
                    'status' => Order::statusLabel($r->status),
                    'cancelled' => $r->status === Order::STATUS_CANCELLED,
                ];
            }
        }

        if (Schema::hasTable('ebay_order_line_items') && Schema::hasTable('ebay_orders')) {
            $rows = DB::table('ebay_order_line_items as li')
                ->join('ebay_orders as o', 'o.ebay_order_id', '=', 'li.ebay_order_id')
                ->whereIn('li.inventory_id', $inventoryIds)
                ->orderByRaw('COALESCE(o.ebay_created_at, o.created_at)')
                ->get(['li.inventory_id', 'li.title', 'li.quantity_purchased', 'li.unit_price', 'li.total_price', 'o.ebay_order_id', 'o.buyer_username', 'o.raw_data', 'o.order_fulfillment_status', 'o.cancel_state', 'o.ebay_created_at', 'o.created_at']);

            foreach ($rows as $r) {
                $raw = is_string($r->raw_data) ? (json_decode($r->raw_data, true) ?: []) : [];
                $buyer = $raw['fulfillmentStartInstructions'][0]['shippingStep']['shipTo']['fullName'] ?? null;
                $soldAt = $raw['creationDate'] ?? ($r->ebay_created_at ?: $r->created_at);
                $qty = max(1, (int) $r->quantity_purchased);
                $cancelled = in_array(strtoupper((string) $r->cancel_state), ['CANCELED', 'CANCELLED'], true);
                $sales[] = [
                    'channel' => 'eBay',
                    'inventory_id' => (int) $r->inventory_id,
                    'order_id' => null,
                    'order_ref' => $r->ebay_order_id,
                    'date' => $soldAt ? \Carbon\Carbon::parse($soldAt)->setTimezone($tz)->format('M d, Y') : '',
                    'customer' => trim(($buyer ?: '') . ($r->buyer_username ? " ({$r->buyer_username})" : '')) ?: '-',
                    'item' => $r->title ?: '-',
                    'quantity' => $qty,
                    'unit_price' => (float) $r->unit_price,
                    'total' => round((float) ($r->total_price ?: $r->unit_price * $qty), 2),
                    'status' => $cancelled ? 'Cancelled' : ucwords(strtolower(str_replace('_', ' ', (string) ($r->order_fulfillment_status ?: 'Sold')))),
                    'cancelled' => $cancelled,
                ];
            }
        }

        return $sales;
    }
}
