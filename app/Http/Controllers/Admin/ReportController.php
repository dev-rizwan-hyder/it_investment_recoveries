<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Pallet;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ReportController extends Controller
{
    // Standard Emission Factors
    protected $EMISSION_FACTORS = [
        'laptop' => 4.5,
        'desktop' => 5.2,
        'monitor' => 3.8,
        'server' => 8.0,
        'default' => 2.5
    ];

    public function index()
    {
        $clients = Client::orderBy('name')->get();
        return view('admin.report.index', compact('clients'));
    }

    public function preview()
    {
        $report = session('admin.report.preview');

        if (!$report || empty($report['items'])) {
            return redirect()->route('admin.report.index')
                ->with('error', 'Please generate a report first.');
        }

        $items = collect($report['items'])->map(function ($item) {
            return (object) $item;
        });
        $results = $report['results'];
        $type = $report['type'] ?? 'All';

        return view('admin.report.preview', compact('items', 'results', 'type'));
    }

    public function fetchItems(Request $request)
    {
        $clientId = $request->client_id;
        $startDate = $request->start_date;
        $endDate = $request->end_date;

        if (!$clientId) {
            return response()->json([]);
        }

        $client = DB::table('clients')->whereNull('deleted_at')->find($clientId);
        if (!$client) {
            return response()->json([]);
        }

        $palletQuery = DB::table('pallets')
            ->where('client_id', (int) $clientId)
            ->whereNull('deleted_at');

        if (!empty($startDate) && !empty($endDate)) {
            $palletQuery->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        } elseif (!empty($startDate)) {
            $palletQuery->where('created_at', '>=', $startDate . ' 00:00:00');
        } elseif (!empty($endDate)) {
            $palletQuery->where('created_at', '<=', $endDate . ' 23:59:59');
        }

        $palletsList = $palletQuery->orderBy('created_at', 'desc')->get();
        $combinedItems = collect();

        foreach ($palletsList as $p) {
            $combinedItems->push((object)[
                'unique_key' => 'pallets_' . $p->id,
                'table_name' => 'pallets',
                'raw_id' => $p->id,
                'name' => $p->description ?: ('Processing Pallet #' . $p->barcode_number),
                'brand' => $p->barcode_number,
                'model' => $p->put_away_location ?: 'N/A',
                'serial_number' => $p->marketing_reference ?: 'N/A',
                'category' => 'Processing Intake',
                'condition' => $p->status ?: 'Received',
                'quantity' => (int) ($p->estimated_count ?? 1),
                'weight' => (float) ($p->net_weight ?? $p->gross_weight ?? 0),
                'source_type' => 'Processing Intake',
                'created_at' => $p->created_at,
            ]);
        }

        return response()->json($combinedItems->values()->toArray());
    }

    public function store(Request $request)
    {
        $selectedKeys = $request->input('selected_items', []);
        $clientId = $request->input('client_id_hidden');

        if (empty($selectedKeys)) {
            return back()->with('error', 'Please select processing entries to generate report.');
        }

        $client = DB::table('clients')->whereNull('deleted_at')->find($clientId);
        if (!$client) {
            return back()->with('error', 'Client information not found.');
        }

        $items = collect();

        foreach ($selectedKeys as $key) {
            if (strpos($key, '_') !== false) {
                $lastUnderscore = strrpos($key, '_');
                $rawId = (int) substr($key, $lastUnderscore + 1);
            } else {
                $rawId = (int) $key;
            }

            $p = DB::table('pallets')->whereNull('deleted_at')->find($rawId);
            if ($p) {
                $items->push((object)[
                    'id' => $p->id,
                    'name' => $p->description ?: ('Processing Pallet #' . $p->barcode_number),
                    'brand' => $p->barcode_number,
                    'model' => $p->put_away_location ?: 'N/A',
                    'serial_number' => $p->marketing_reference ?: 'N/A',
                    'category' => 'Processing Intake',
                    'condition' => $p->status ?: 'Received',
                    'quantity' => (int) ($p->estimated_count ?? 1),
                    'weight' => (float) ($p->net_weight ?? $p->gross_weight ?? 0),
                    'client_display_name' => $client->name,
                    'company' => $client->company,
                    'address' => $client->address,
                    'email' => $client->email,
                    'phone' => $client->phone,
                ]);
            }
        }

        if ($items->isEmpty()) {
            return back()->with('error', 'No selected processing entries could be found.');
        }

        $totalUnits = $items->sum('quantity');
        $totalWeightLbs = (float) $items->sum('weight');
        $co2AvoidedLbs = 0;

        foreach ($items as $item) {
            $catKey = strtolower($item->category ?? '');
            $factor = $this->EMISSION_FACTORS[$catKey] ?? $this->EMISSION_FACTORS['default'];
            $co2AvoidedLbs += ((float) ($item->weight ?? 0) * $factor);
        }

        $results = [
            'totalUnits' => $totalUnits,
            'totalWeightLbs' => $totalWeightLbs,
            'co2AvoidedLbs' => $co2AvoidedLbs,
            'treesEquivalent' => round($co2AvoidedLbs / 48),
            'carsOffRoadDays' => round($co2AvoidedLbs / 24.6),
            'homesEnergyDays' => round($co2AvoidedLbs / 30),
            'waterSavedGallons' => round($totalWeightLbs * 0.5),
        ];

        $items = $items->values();

        session()->put('admin.report.preview', [
            'items' => $items->toArray(),
            'results' => $results,
            'type' => 'Processing Intake',
            'client_email' => $client->email ?? null,
            'client_name' => $client->name ?? null,
        ]);

        return redirect()->route('admin.report.preview', [
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
        ]);
    }

    public function sendEmail(Request $request)
    {
        $report = session('admin.report.preview');

        if (!$report || empty($report['items'])) {
            return back()->with('error', 'Please generate the report again before sending it by email.');
        }

        $email = $request->input('client_email') ?: ($report['client_email'] ?? null);

        if (!$email) {
            return back()->with('error', 'Client email address is missing for this report.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', 'Client email address is invalid.');
        }

        $defaultMailer = config('mail.default');
        if (in_array($defaultMailer, ['log', 'array'], true)) {
            return back()->with(
                'error',
                'Email delivery is not configured. Current mailer is "' . $defaultMailer . '". Update MAIL_MAILER and SMTP settings in .env to send real emails.'
            );
        }

        $items = collect($report['items'])->map(function ($item) {
            return (object) $item;
        });
        $results = $report['results'];
        $type = $report['type'] ?? 'All';

        $pdf = Pdf::loadView('admin.report.pdf', [
            'items' => $items,
            'results' => $results,
            'type' => $type,
        ]);

        $clientName = $report['client_name'] ?? ($items->first()->client_display_name ?? 'Client');

        try {
            Mail::html(
                '<p>Hello,</p><p>Your ESG Impact Report is attached to this email as a PDF.</p><p>Regards,<br>IT Investment Portal</p>',
                function ($message) use ($email, $clientName, $pdf) {
                    $message->to($email)
                        ->subject('ESG Impact Report - ' . $clientName)
                        ->attachData($pdf->output(), 'esg-impact-report.pdf', [
                            'mime' => 'application/pdf',
                        ]);
                }
            );
        } catch (\Throwable $e) {
            Log::error('Failed to send ESG report email.', [
                'email' => $email,
                'client_name' => $clientName,
                'mailer' => $defaultMailer,
                'message' => $e->getMessage(),
            ]);

            return back()->with('error', 'Failed to send email. Please verify SMTP settings and try again.');
        }

        return back()->with('success', 'Report emailed successfully to ' . $email . '.');
    }

    public function debugData(Request $request)
    {
        $clientId = $request->client_id;

        if (!$clientId) {
            return response()->json(['error' => 'No client ID provided']);
        }

        return response()->json([
            'client_id' => $clientId,
            'pallets' => DB::table('pallets')
                ->where('client_id', $clientId)
                ->select('id', 'barcode_number', 'created_at')
                ->get(),
            'ecommerce_items' => DB::table('ecommerce_items')
                ->select('id', 'pallet_number', 'status', 'created_at', 'category', 'quantity', 'weight')
                ->limit(5)
                ->get(),
            'refurbishing_items' => DB::table('refurbishing_items')
                ->select('id', 'pallet_number', 'status', 'created_at', 'category', 'quantity', 'weight')
                ->limit(5)
                ->get(),
            'universal_waste_items' => DB::table('universal_waste_items')
                ->select('id', 'pallet_number', 'status', 'created_at', 'category', 'quantity', 'weight')
                ->limit(5)
                ->get(),
            'data_destruction_items' => DB::table('data_destruction_items')
                ->select('id', 'pallet_number', 'status', 'created_at', 'category', 'quantity', 'weight')
                ->limit(5)
                ->get(),
        ]);
    }

    /**
     * Vendor Intake Report: list pallets and aggregated qty/price per vendor.
     */
    public function vendorReport(Request $request)
    {
        $clients = Client::orderBy('name')->get(['id', 'name', 'company', 'email', 'phone']);
        $selectedClientId = $request->filled('client_id') ? (int) $request->input('client_id') : null;
        $startDate = trim((string) $request->input('start_date', ''));
        $endDate = trim((string) $request->input('end_date', ''));
        $stream = trim((string) $request->input('stream', ''));
        if ($startDate === '') {
            $startDate = now()->startOfMonth()->format('Y-m-d');
        }
        if ($endDate === '') {
            $endDate = now()->endOfMonth()->format('Y-m-d');
        }

        $selectedClient = $selectedClientId ? $clients->firstWhere('id', $selectedClientId) : null;
        $reportData = $selectedClient
            ? $this->buildVendorPalletData($selectedClient->id, $startDate, $endDate, $stream ?: null)
            : ['pallets' => collect(), 'summary' => ['total_pallets' => 0, 'total_pallet_qty' => 0, 'total_items_qty' => 0, 'total_weight' => 0, 'total_value' => 0]];

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'client' => $selectedClient ? [
                    'id' => $selectedClient->id,
                    'name' => $selectedClient->name,
                    'company' => $selectedClient->company,
                ] : null,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'stream' => $stream,
                'pallets' => $reportData['pallets']->values(),
                'summary' => $reportData['summary'],
                'export_url' => $selectedClient
                    ? route('admin.report.vendor.export', ['client_id' => $selectedClient->id, 'start_date' => $startDate, 'end_date' => $endDate, 'stream' => $stream])
                    : null,
            ]);
        }

        return view('admin.report.vendor', [
            'clients' => $clients,
            'selectedClient' => $selectedClient,
            'selectedClientId' => $selectedClientId,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'stream' => $stream,
            'pallets' => $reportData['pallets'],
            'summary' => $reportData['summary'],
        ]);
    }

    /**
     * AJAX endpoint: return all items inside a specific pallet for the popup modal.
     */
    public function vendorPalletItems(Request $request, Pallet $pallet)
    {
        $stream = trim((string) $request->input('stream', '')) ?: null;
        $items = $this->fetchItemsForPallet($pallet, $stream);
        $totalQty = array_sum(array_column($items, 'quantity'));
        $totalValue = array_sum(array_column($items, 'total_price'));

        return response()->json([
            'success' => true,
            'pallet' => [
                'id' => $pallet->id,
                'barcode_number' => $pallet->barcode_number,
                'status' => $pallet->status,
                'description' => $pallet->description,
                'put_away_location' => $pallet->put_away_location,
                'estimated_count' => (int) ($pallet->estimated_count ?? 0),
                'net_weight' => (float) ($pallet->net_weight ?? $pallet->gross_weight ?? 0),
                'created_at' => optional($pallet->created_at)->format('M d, Y h:i A'),
            ],
            'items' => $items,
            'summary' => [
                'item_rows' => count($items),
                'total_qty' => $totalQty,
                'total_value' => round($totalValue, 2),
            ],
        ]);
    }

    /**
     * Render formal printable report for a single pallet's intake items.
     */
    public function vendorPalletPrint(Request $request, Pallet $pallet)
    {
        $pallet->load('client');
        $stream = trim((string) $request->input('stream', '')) ?: null;
        $items = $this->fetchItemsForPallet($pallet, $stream);
        $totalQty = array_sum(array_column($items, 'quantity'));
        $totalWeight = array_sum(array_column($items, 'weight'));
        $totalValue = array_sum(array_column($items, 'total_price'));

        return view('admin.report.vendor-pallet-print', [
            'pallet' => $pallet,
            'client' => $pallet->client,
            'tracking' => app(\App\Services\Reports\PalletTrackingService::class)->forPallet($pallet),
            'items' => $items,
            'summary' => [
                'item_rows' => count($items),
                'total_qty' => $totalQty,
                'total_weight' => round($totalWeight, 2),
                'total_value' => round($totalValue, 2),
            ],
        ]);
    }

    /**
     * Export Vendor Intake Report as CSV.
     */
    public function exportVendorReport(Request $request)
    {
        $clientId = (int) $request->input('client_id');
        $client = Client::findOrFail($clientId);
        $startDate = trim((string) $request->input('start_date', '')) ?: now()->startOfMonth()->format('Y-m-d');
        $endDate = trim((string) $request->input('end_date', '')) ?: now()->endOfMonth()->format('Y-m-d');
        $stream = trim((string) $request->input('stream', '')) ?: null;

        $reportData = $this->buildVendorPalletData($client->id, $startDate, $endDate, $stream);
        $filename = 'vendor_intake_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $client->name) . '_' . date('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($reportData, $client) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Vendor', $client->name, 'Company', $client->company ?: '-', 'Email', $client->email ?: '-']);
            fputcsv($out, []);
            fputcsv($out, ['Pallet Barcode', 'Date', 'Description', 'Location', 'Status', 'Pallet Est. Qty', 'Intake Items Qty', 'Net Weight (lbs)', 'Total Value ($)']);

            foreach ($reportData['pallets'] as $p) {
                fputcsv($out, [
                    $p->barcode_number,
                    $p->formatted_date,
                    $p->description ?: '-',
                    $p->put_away_location ?: '-',
                    $p->status,
                    $p->estimated_count,
                    $p->items_qty,
                    number_format($p->weight, 2, '.', ''),
                    number_format($p->total_value, 2, '.', ''),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function streamMatches(?string $filterStream, string $tableKey): bool
    {
        if (empty($filterStream)) {
            return true;
        }

        return match ($filterStream) {
            'refurb_ecommerce' => in_array($tableKey, ['refurbishing_items', 'ecommerce_items'], true),
            'nist_data' => $tableKey === 'data_destruction_items',
            'it_assets' => $tableKey === 'it_assets_items',
            'consignment' => $tableKey === 'consignment_items',
            'repair' => $tableKey === 'repair_entries',
            'universal_waste' => $tableKey === 'universal_waste_items',
            'inventory' => $tableKey === 'inventories',
            default => true,
        };
    }

    private function buildVendorPalletData(int $clientId, ?string $startDate, ?string $endDate, ?string $stream = null): array
    {
        $query = Pallet::where('client_id', $clientId);
        if ($startDate && $endDate) {
            $query->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        } elseif ($startDate) {
            $query->where('created_at', '>=', $startDate . ' 00:00:00');
        } elseif ($endDate) {
            $query->where('created_at', '<=', $endDate . ' 23:59:59');
        }

        $pallets = $query->orderBy('created_at', 'desc')->get();
        if ($pallets->isEmpty()) {
            return [
                'pallets' => collect(),
                'summary' => [
                    'total_pallets' => 0,
                    'total_pallet_qty' => 0,
                    'total_items_qty' => 0,
                    'total_weight' => 0,
                    'total_value' => 0,
                ],
            ];
        }

        $palletIds = $pallets->pluck('id')->all();
        $barcodes = $pallets->pluck('barcode_number')->filter()->unique()->values()->all();

        $idToBarcode = [];
        $statsByBarcode = [];
        foreach ($pallets as $p) {
            $idToBarcode[$p->id] = $p->barcode_number;
            $statsByBarcode[$p->barcode_number] = [
                'items_count' => 0,
                'items_qty' => 0,
                'total_value' => 0.0,
                'streams' => [],
            ];
        }

        $accumulate = function (string $barcode, string $stream, int $qty, float $unitPrice) use (&$statsByBarcode) {
            if (!isset($statsByBarcode[$barcode])) {
                return;
            }
            $statsByBarcode[$barcode]['items_count']++;
            $statsByBarcode[$barcode]['items_qty'] += $qty;
            $statsByBarcode[$barcode]['total_value'] += ($qty * $unitPrice);
            $statsByBarcode[$barcode]['streams'][$stream] = ($statsByBarcode[$barcode]['streams'][$stream] ?? 0) + $qty;
        };

        $streamTables = [
            'refurbishing_items' => 'Refurb',
            'ecommerce_items' => 'E-commerce',
            'it_assets_items' => 'IT Assets',
            'consignment_items' => 'Consignment',
            'data_destruction_items' => 'NIST / Data',
            'universal_waste_items' => 'Universal Waste',
        ];

        foreach ($streamTables as $table => $label) {
            if (!$this->streamMatches($stream, $table)) continue;
            if (!Schema::hasTable($table)) continue;
            $rows = DB::table($table)
                ->whereNull('deleted_at')
                ->where(function ($q) use ($palletIds, $barcodes) {
                    $q->whereIn('pallet_id', $palletIds);
                    if (!empty($barcodes)) {
                        $q->orWhereIn('pallet_number', $barcodes);
                    }
                })
                ->get(['pallet_id', 'pallet_number', 'quantity', 'estimated_value']);

            foreach ($rows as $r) {
                $bc = $r->pallet_number ?: ($idToBarcode[$r->pallet_id] ?? null);
                if ($bc) {
                    $accumulate($bc, $label, max(1, (int) ($r->quantity ?? 1)), (float) ($r->estimated_value ?? 0));
                }
            }
        }

        if ($this->streamMatches($stream, 'repair_entries') && Schema::hasTable('repair_entries') && !empty($barcodes)) {
            $repairs = DB::table('repair_entries')
                ->whereNull('deleted_at')
                ->where(function ($q) use ($barcodes) {
                    $q->whereIn('pallet_info', $barcodes)
                      ->orWhereIn('item_barcode', $barcodes);
                })
                ->get(['pallet_info', 'item_barcode', 'quantity', 'price', 'cost_estimate']);

            foreach ($repairs as $r) {
                $bc = isset($statsByBarcode[$r->pallet_info]) ? $r->pallet_info : $r->item_barcode;
                if ($bc) {
                    $accumulate($bc, 'Repair', max(1, (int) ($r->quantity ?? 1)), (float) ($r->price ?: $r->cost_estimate ?: 0));
                }
            }
        }

        if ($this->streamMatches($stream, 'inventories') && Schema::hasTable('inventories') && !empty($barcodes)) {
            $inventories = DB::table('inventories')
                ->whereNull('deleted_at')
                ->where(function ($q) use ($barcodes) {
                    $q->whereIn('pallet_number', $barcodes)
                      ->orWhereIn('barcode', $barcodes);
                })
                ->get(['pallet_number', 'barcode', 'quantity', 'price', 'estimated_value']);

            foreach ($inventories as $r) {
                $bc = isset($statsByBarcode[$r->pallet_number]) ? $r->pallet_number : $r->barcode;
                if ($bc) {
                    $accumulate($bc, 'Inventory', max(1, (int) ($r->quantity ?? 1)), (float) ($r->price ?: $r->estimated_value ?: 0));
                }
            }
        }

        $totalPalletQty = 0;
        $totalItemsQty = 0;
        $totalWeight = 0.0;
        $totalValue = 0.0;

        $salesByBarcode = app(\App\Services\Reports\PalletTrackingService::class)->summariesForPallets($pallets);

        $enriched = $pallets->map(function ($p) use ($statsByBarcode, $salesByBarcode, &$totalPalletQty, &$totalItemsQty, &$totalWeight, &$totalValue) {
            $sale = $salesByBarcode[$p->barcode_number] ?? [];
            $st = $statsByBarcode[$p->barcode_number] ?? ['items_count' => 0, 'items_qty' => 0, 'total_value' => 0.0, 'streams' => []];
            $estQty = (int) ($p->estimated_count ?? 0);
            $weight = (float) ($p->net_weight ?? $p->gross_weight ?? 0);

            return (object) [
                'id' => $p->id,
                'barcode_number' => $p->barcode_number,
                'description' => $p->description,
                'put_away_location' => $p->put_away_location,
                'status' => $p->status,
                'estimated_count' => $estQty,
                'items_count' => $st['items_count'],
                'items_qty' => $st['items_qty'],
                'weight' => $weight,
                'total_value' => $st['total_value'],
                'streams' => $st['streams'],
                'inventory_qty' => (int) ($sale['inventory_qty'] ?? 0),
                'sold_qty' => (int) ($sale['sold_qty'] ?? 0),
                'sales_total' => (float) ($sale['revenue'] ?? 0),
                'formatted_date' => optional($p->created_at)->format('M d, Y') ?: '-',
            ];
        });

        if (!empty($stream)) {
            $enriched = $enriched->filter(fn ($p) => $p->items_count > 0)->values();
        }

        foreach ($enriched as $ep) {
            $totalPalletQty += $ep->estimated_count;
            $totalItemsQty += $ep->items_qty;
            $totalWeight += $ep->weight;
            $totalValue += $ep->total_value;
        }

        return [
            'pallets' => $enriched,
            'summary' => [
                'total_pallets' => $enriched->count(),
                'total_pallet_qty' => $totalPalletQty,
                'total_items_qty' => $totalItemsQty,
                'total_weight' => round($totalWeight, 2),
                'total_value' => round($totalValue, 2),
                'total_sold_qty' => (int) $enriched->sum('sold_qty'),
                'total_sales' => round((float) $enriched->sum('sales_total'), 2),
            ],
        ];
    }

    private function fetchItemsForPallet(Pallet $pallet, ?string $stream = null): array
    {
        $items = [];
        $palletId = $pallet->id;
        $barcode = $pallet->barcode_number;

        $streamTables = [
            'refurbishing_items' => 'Refurbishing',
            'ecommerce_items' => 'E-commerce',
            'it_assets_items' => 'IT Assets',
            'consignment_items' => 'Consignment',
            'data_destruction_items' => 'NIST / Data',
            'universal_waste_items' => 'Universal Waste',
        ];

        foreach ($streamTables as $table => $label) {
            if (!$this->streamMatches($stream, $table)) continue;
            if (!Schema::hasTable($table)) continue;
            $rows = DB::table($table)
                ->whereNull('deleted_at')
                ->where(function ($q) use ($palletId, $barcode) {
                    $q->where('pallet_id', $palletId);
                    if (!empty($barcode)) {
                        $q->orWhere('pallet_number', $barcode);
                    }
                })
                ->get(['name', 'brand', 'model', 'category', 'barcode', 'serial_number', 'quantity', 'estimated_value', 'weight', 'status']);

            foreach ($rows as $r) {
                $qty = max(1, (int) ($r->quantity ?? 1));
                $unitPrice = (float) ($r->estimated_value ?? 0);
                $items[] = [
                    'stream' => $label,
                    'name' => $r->name ?: trim(($r->brand ?? '') . ' ' . ($r->model ?? '')) ?: 'Unnamed Item',
                    'brand_model' => trim(($r->brand ?? '') . ' ' . ($r->model ?? '')) ?: '-',
                    'category' => $r->category ?: '-',
                    'barcode_serial' => $r->serial_number ?: ($r->barcode ?: '-'),
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'total_price' => round($qty * $unitPrice, 2),
                    'weight' => (float) ($r->weight ?? 0),
                    'status' => $r->status ?: '-',
                ];
            }
        }

        if ($this->streamMatches($stream, 'repair_entries') && Schema::hasTable('repair_entries') && !empty($barcode)) {
            $repairs = DB::table('repair_entries')
                ->whereNull('deleted_at')
                ->where(function ($q) use ($barcode) {
                    $q->where('pallet_info', $barcode)
                      ->orWhere('item_barcode', $barcode);
                })
                ->get(['device_type', 'brand_category', 'item_description', 'category', 'serial_number', 'item_barcode', 'quantity', 'price', 'cost_estimate', 'status']);

            foreach ($repairs as $r) {
                $qty = max(1, (int) ($r->quantity ?? 1));
                $unitPrice = (float) ($r->price ?: $r->cost_estimate ?: 0);
                $items[] = [
                    'stream' => 'Repair',
                    'name' => $r->item_description ?: $r->device_type ?: 'Repair Item',
                    'brand_model' => $r->brand_category ?: '-',
                    'category' => $r->category ?: '-',
                    'barcode_serial' => $r->serial_number ?: ($r->item_barcode ?: '-'),
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'total_price' => round($qty * $unitPrice, 2),
                    'weight' => 0.0,
                    'status' => $r->status ?: '-',
                ];
            }
        }

        if ($this->streamMatches($stream, 'inventories') && Schema::hasTable('inventories') && !empty($barcode)) {
            $inventories = DB::table('inventories')
                ->whereNull('deleted_at')
                ->where(function ($q) use ($barcode) {
                    $q->where('pallet_number', $barcode)
                      ->orWhere('barcode', $barcode);
                })
                ->get(['name', 'brand', 'model', 'brand_category', 'category', 'barcode', 'serial_number', 'quantity', 'price', 'estimated_value', 'weight', 'status']);

            foreach ($inventories as $r) {
                $qty = max(1, (int) ($r->quantity ?? 1));
                $unitPrice = (float) ($r->price ?: $r->estimated_value ?: 0);
                $items[] = [
                    'stream' => 'Inventory',
                    'name' => $r->name ?: 'Inventory Item',
                    'brand_model' => $r->brand_category ?: trim(($r->brand ?? '') . ' ' . ($r->model ?? '')) ?: '-',
                    'category' => $r->category ?: '-',
                    'barcode_serial' => $r->serial_number ?: ($r->barcode ?: '-'),
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'total_price' => round($qty * $unitPrice, 2),
                    'weight' => (float) ($r->weight ?? 0),
                    'status' => $r->status ?: '-',
                ];
            }
        }

        return $items;
    }

    /**
     * Stock Report: live inventory stock, available qty, used qty, and valuation.
     */
    public function stockReport(Request $request)
    {
        $data = $this->buildStockReportData($request, true);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'items' => $data['items'],
                'pagination' => $data['pagination'],
                'summary' => $data['summary'],
                'print_url' => route('admin.report.stock.print', $request->only(['search', 'category', 'stock_state', 'pallet_number', 'sync_status'])),
                'export_url' => route('admin.report.stock.export', $request->only(['search', 'category', 'stock_state', 'pallet_number', 'sync_status'])),
            ]);
        }

        $categories = DB::table('inventories')
            ->whereNull('deleted_at')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $palletsList = DB::table('inventories')
            ->whereNull('deleted_at')
            ->whereNotNull('pallet_number')
            ->where('pallet_number', '!=', '')
            ->distinct()
            ->orderBy('pallet_number')
            ->pluck('pallet_number');

        return view('admin.report.stock', [
            'items' => $data['items'],
            'pagination' => $data['pagination'],
            'summary' => $data['summary'],
            'categories' => $categories,
            'palletsList' => $palletsList,
            'filters' => [
                'search' => trim((string) $request->input('search', '')),
                'category' => trim((string) $request->input('category', '')),
                'stock_state' => trim((string) $request->input('stock_state', '')),
                'pallet_number' => trim((string) $request->input('pallet_number', '')),
                'sync_status' => trim((string) $request->input('sync_status', '')),
            ],
        ]);
    }

    /**
     * Formal printable Stock Report view.
     */
    public function stockReportPrint(Request $request)
    {
        $data = $this->buildStockReportData($request, false);

        return view('admin.report.stock-print', [
            'items' => $data['items'],
            'summary' => $data['summary'],
            'filters' => [
                'search' => trim((string) $request->input('search', '')),
                'category' => trim((string) $request->input('category', '')),
                'stock_state' => trim((string) $request->input('stock_state', '')),
                'pallet_number' => trim((string) $request->input('pallet_number', '')),
                'sync_status' => trim((string) $request->input('sync_status', '')),
            ],
        ]);
    }

    /**
     * Export Stock Report as CSV.
     */
    public function exportStockReport(Request $request)
    {
        $data = $this->buildStockReportData($request, false);
        $filename = 'stock_report_' . date('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'ID', 'Barcode', 'Item Name', 'Brand / Model', 'Category', 'Sub Category',
                'Pallet', 'Location', 'Total Qty', 'Used/Sold Qty', 'Available Qty',
                'Unit Price ($)', 'Available Value ($)', 'Stock State', 'Store Synced',
            ]);

            foreach ($data['items'] as $item) {
                fputcsv($out, [
                    $item['id'],
                    $item['barcode'],
                    $item['name'],
                    $item['brand_model'],
                    $item['category'],
                    $item['sub_category'],
                    $item['pallet_number'],
                    $item['put_away_location'],
                    $item['total_qty'],
                    $item['used_qty'],
                    $item['available_qty'],
                    number_format($item['unit_price'], 2, '.', ''),
                    number_format($item['available_value'], 2, '.', ''),
                    $item['stock_state'],
                    $item['store_synced'] ? 'Yes' : 'No',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function buildStockReportData(Request $request, bool $paginate = true): array
    {
        $search = trim((string) $request->input('search', ''));
        $category = trim((string) $request->input('category', ''));
        $stockState = trim((string) $request->input('stock_state', ''));
        $palletNumber = trim((string) $request->input('pallet_number', ''));
        $syncStatus = trim((string) $request->input('sync_status', ''));

        $baseQuery = DB::table('inventories')->whereNull('deleted_at');

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhere('model', 'like', "%{$search}%")
                  ->orWhere('brand_category', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%");
            });
        }

        if ($category !== '') {
            $baseQuery->where('category', $category);
        }

        if ($palletNumber !== '') {
            $baseQuery->where('pallet_number', $palletNumber);
        }

        if ($syncStatus === 'synced') {
            $baseQuery->where(function ($q) {
                $q->where('store_synced', 1)->orWhere('sync_status', 'synced');
            });
        } elseif ($syncStatus === 'unsynced') {
            $baseQuery->where(function ($q) {
                $q->whereNull('store_synced')->orWhere('store_synced', 0);
            });
        }

        if ($stockState === 'in_stock') {
            $baseQuery->whereRaw('(COALESCE(quantity, 0) - COALESCE(reuse_quantity, 0)) > 5');
        } elseif ($stockState === 'low_stock') {
            $baseQuery->whereRaw('(COALESCE(quantity, 0) - COALESCE(reuse_quantity, 0)) BETWEEN 1 AND 5');
        } elseif ($stockState === 'out_of_stock') {
            $baseQuery->whereRaw('(COALESCE(quantity, 0) - COALESCE(reuse_quantity, 0)) <= 0');
        }

        // Fast SQL aggregate summary across ALL matching rows
        $agg = (clone $baseQuery)->selectRaw("
            COUNT(*) as total_skus,
            COALESCE(SUM(COALESCE(quantity, 0)), 0) as total_qty,
            COALESCE(SUM(COALESCE(reuse_quantity, 0)), 0) as used_qty,
            COALESCE(SUM(GREATEST(0, COALESCE(quantity, 0) - COALESCE(reuse_quantity, 0))), 0) as available_qty,
            COALESCE(SUM(GREATEST(0, COALESCE(quantity, 0) - COALESCE(reuse_quantity, 0)) * COALESCE(NULLIF(price, 0), estimated_value, 0)), 0) as total_available_value,
            SUM(CASE WHEN (COALESCE(quantity, 0) - COALESCE(reuse_quantity, 0)) > 5 THEN 1 ELSE 0 END) as in_stock_count,
            SUM(CASE WHEN (COALESCE(quantity, 0) - COALESCE(reuse_quantity, 0)) BETWEEN 1 AND 5 THEN 1 ELSE 0 END) as low_stock_count,
            SUM(CASE WHEN (COALESCE(quantity, 0) - COALESCE(reuse_quantity, 0)) <= 0 THEN 1 ELSE 0 END) as out_of_stock_count,
            SUM(CASE WHEN store_synced = 1 OR sync_status = 'synced' THEN 1 ELSE 0 END) as synced_count
        ")->first();

        $summary = [
            'total_skus' => (int) ($agg->total_skus ?? 0),
            'total_qty' => (int) ($agg->total_qty ?? 0),
            'used_qty' => (int) ($agg->used_qty ?? 0),
            'available_qty' => (int) ($agg->available_qty ?? 0),
            'total_available_value' => round((float) ($agg->total_available_value ?? 0), 2),
            'in_stock_count' => (int) ($agg->in_stock_count ?? 0),
            'low_stock_count' => (int) ($agg->low_stock_count ?? 0),
            'out_of_stock_count' => (int) ($agg->out_of_stock_count ?? 0),
            'synced_count' => (int) ($agg->synced_count ?? 0),
        ];

        $selectCols = [
            'id', 'barcode', 'name', 'brand', 'model', 'brand_category',
            'category', 'sub_category', 'pallet_number', 'put_away_location',
            'quantity', 'reuse_quantity', 'price', 'estimated_value',
            'status', 'store_synced', 'sync_status', 'updated_at',
        ];

        $perPage = 50;
        $page = max(1, (int) $request->input('page', 1));
        $totalRows = $summary['total_skus'];
        $lastPage = max(1, (int) ceil($totalRows / $perPage));
        if ($page > $lastPage) $page = $lastPage;

        $rowsQuery = (clone $baseQuery)->select($selectCols)->orderByDesc('id');
        if ($paginate) {
            $rowsQuery->offset(($page - 1) * $perPage)->limit($perPage);
        } else {
            $rowsQuery->limit(2000);
        }

        $items = $rowsQuery->get()->map(function ($r) {
            $totalQty = (int) ($r->quantity ?? 0);
            $usedQty = (int) ($r->reuse_quantity ?? 0);
            $availableQty = max(0, $totalQty - $usedQty);
            $unitPrice = (float) ($r->price ?: $r->estimated_value ?: 0);
            $availableValue = round($availableQty * $unitPrice, 2);

            if ($availableQty <= 0) {
                $state = 'Out of Stock';
            } elseif ($availableQty <= 5) {
                $state = 'Low Stock';
            } else {
                $state = 'In Stock';
            }

            return [
                'id' => $r->id,
                'barcode' => $r->barcode ?: '-',
                'name' => $r->name ?: 'Unnamed Item',
                'brand_model' => $r->brand_category ?: trim(($r->brand ?? '') . ' ' . ($r->model ?? '')) ?: '-',
                'category' => $r->category ?: '-',
                'sub_category' => $r->sub_category ?: '-',
                'pallet_number' => $r->pallet_number ?: '-',
                'put_away_location' => $r->put_away_location ?: '-',
                'total_qty' => $totalQty,
                'used_qty' => $usedQty,
                'available_qty' => $availableQty,
                'unit_price' => $unitPrice,
                'available_value' => $availableValue,
                'stock_state' => $state,
                'store_synced' => (bool) ($r->store_synced || $r->sync_status === 'synced'),
                'view_url' => route('admin.inventory.show', $r->id),
            ];
        })->values()->all();

        return [
            'items' => $items,
            'summary' => $summary,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $totalRows,
                'last_page' => $lastPage,
                'from' => $totalRows > 0 ? (($page - 1) * $perPage) + 1 : 0,
                'to' => min($totalRows, $page * $perPage),
            ],
        ];
    }

    /**
     * Employee Report: attendance, hours worked, leaves, and payroll summary.
     */
    public function employeeReport(Request $request)
    {
        $data = $this->buildEmployeeReportData($request);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'employees' => $data['rows'],
                'summary' => $data['summary'],
                'start_date' => $data['filters']['start_date'],
                'end_date' => $data['filters']['end_date'],
                'print_url' => route('admin.report.employees.print', $data['filters']),
                'export_url' => route('admin.report.employees.export', $data['filters']),
            ]);
        }

        $allEmployees = DB::table('employees')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name', 'employee_id']);

        $departments = Schema::hasTable('departments')
            ? DB::table('departments')->whereNull('deleted_at')->orderBy('department')->get(['id', DB::raw('department as name')])
            : collect();

        return view('admin.report.employees', [
            'rows' => $data['rows'],
            'summary' => $data['summary'],
            'filters' => $data['filters'],
            'allEmployees' => $allEmployees,
            'departments' => $departments,
        ]);
    }

    /**
     * Formal printable Employee Report.
     */
    public function employeeReportPrint(Request $request)
    {
        $data = $this->buildEmployeeReportData($request);

        return view('admin.report.employees-print', [
            'rows' => $data['rows'],
            'summary' => $data['summary'],
            'filters' => $data['filters'],
        ]);
    }

    /**
     * Export Employee Report as CSV.
     */
    public function exportEmployeeReport(Request $request)
    {
        $data = $this->buildEmployeeReportData($request);
        $filename = 'employee_report_' . date('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Emp Code', 'Employee Name', 'Department', 'Email', 'Phone',
                'Status', 'Present Days', 'Absent Days', 'Hours Worked',
                'Remaining Leaves', 'Payrolls Count', 'Net Payroll ($)',
            ]);

            foreach ($data['rows'] as $r) {
                fputcsv($out, [
                    $r['employee_code'],
                    $r['name'],
                    $r['department'],
                    $r['email'],
                    $r['phone'],
                    $r['status'],
                    $r['present_days'],
                    $r['absent_days'],
                    number_format($r['hours_worked'], 2, '.', ''),
                    $r['remaining_leaves'],
                    $r['payroll_count'],
                    number_format($r['net_payroll'], 2, '.', ''),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function buildEmployeeReportData(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));
        $employeeId = $request->filled('employee_id') ? (int) $request->input('employee_id') : null;
        $departmentId = $request->filled('department_id') ? (int) $request->input('department_id') : null;
        $startDate = trim((string) $request->input('start_date', '')) ?: now(config('hr.timezone'))->startOfMonth()->format('Y-m-d');
        $endDate = trim((string) $request->input('end_date', '')) ?: now(config('hr.timezone'))->endOfMonth()->format('Y-m-d');

        $empQuery = DB::table('employees as e')
            ->leftJoin('departments as d', 'e.employee_department_id', '=', 'd.id')
            ->whereNull('e.deleted_at')
            ->select([
                'e.id',
                'e.employee_id',
                'e.name',
                'e.email',
                'e.mobile_number',
                'e.employee_status',
                'e.is_resigned',
                'e.joining_date',
                'e.remaining_leaves',
                'd.department as department_name',
            ])
            ->orderBy('e.name');

        if ($employeeId) {
            $empQuery->where('e.id', $employeeId);
        }
        if ($departmentId) {
            $empQuery->where('e.employee_department_id', $departmentId);
        }
        if ($search !== '') {
            $empQuery->where(function ($q) use ($search) {
                $q->where('e.name', 'like', "%{$search}%")
                  ->orWhere('e.employee_id', 'like', "%{$search}%")
                  ->orWhere('e.email', 'like', "%{$search}%")
                  ->orWhere('e.mobile_number', 'like', "%{$search}%");
            });
        }

        $employees = $empQuery->get();
        $empIds = $employees->pluck('id')->all();

        $attendanceByEmp = [];
        if (!empty($empIds) && Schema::hasTable('attendances')) {
            $attRows = DB::table('attendances')
                ->whereNull('deleted_at')
                ->whereIn('employee_id', $empIds)
                ->whereBetween('attendance_date', [$startDate, $endDate])
                ->get(['employee_id', 'attendance', 'working_hours', 'stay_hours']);

            foreach ($attRows as $a) {
                if (!isset($attendanceByEmp[$a->employee_id])) {
                    $attendanceByEmp[$a->employee_id] = ['present' => 0, 'absent' => 0, 'hours' => 0.0];
                }
                $val = strtolower((string) $a->attendance);
                if (in_array($val, ['present', 'p', 'late', 'half day', 'half-day'], true)) {
                    $attendanceByEmp[$a->employee_id]['present']++;
                } elseif (in_array($val, ['absent', 'a', 'leave'], true)) {
                    $attendanceByEmp[$a->employee_id]['absent']++;
                }
                $attendanceByEmp[$a->employee_id]['hours'] += (float) ($a->working_hours ?: $a->stay_hours ?: 0);
            }
        }

        $payrollByEmp = [];
        if (!empty($empIds) && Schema::hasTable('payrolls')) {
            $payRows = DB::table('payrolls')
                ->whereNull('deleted_at')
                ->whereIn('employee_id', $empIds)
                ->whereBetween('pay_period_start', [$startDate, $endDate])
                ->selectRaw('employee_id, COUNT(*) as cnt, COALESCE(SUM(net_salary), 0) as total_net')
                ->groupBy('employee_id')
                ->get();

            foreach ($payRows as $pr) {
                $payrollByEmp[$pr->employee_id] = [
                    'count' => (int) $pr->cnt,
                    'net' => (float) $pr->total_net,
                ];
            }
        }

        $activeCount = 0;
        $totalPresent = 0;
        $totalHours = 0.0;
        $totalNetPayroll = 0.0;

        $rows = $employees->map(function ($e) use ($attendanceByEmp, $payrollByEmp, &$activeCount, &$totalPresent, &$totalHours, &$totalNetPayroll) {
            $att = $attendanceByEmp[$e->id] ?? ['present' => 0, 'absent' => 0, 'hours' => 0.0];
            $pay = $payrollByEmp[$e->id] ?? ['count' => 0, 'net' => 0.0];
            $isActive = !$e->is_resigned && strtolower((string) ($e->employee_status ?? 'active')) !== 'inactive';
            $statusLabel = $e->is_resigned ? 'Resigned' : ($e->employee_status ?: 'Active');

            if ($isActive) $activeCount++;
            $totalPresent += $att['present'];
            $totalHours += $att['hours'];
            $totalNetPayroll += $pay['net'];

            return [
                'id' => $e->id,
                'employee_code' => $e->employee_id ?: ('EMP-' . $e->id),
                'name' => $e->name,
                'department' => $e->department_name ?: '-',
                'email' => $e->email ?: '-',
                'phone' => $e->mobile_number ?: '-',
                'status' => $statusLabel,
                'is_active' => $isActive,
                'joining_date' => $e->joining_date ? date('M d, Y', strtotime($e->joining_date)) : '-',
                'remaining_leaves' => (int) ($e->remaining_leaves ?? 0),
                'present_days' => $att['present'],
                'absent_days' => $att['absent'],
                'hours_worked' => round($att['hours'], 2),
                'payroll_count' => $pay['count'],
                'net_payroll' => round($pay['net'], 2),
                'profile_url' => route('admin.employees.profile-report', $e->id),
            ];
        })->values()->all();

        return [
            'rows' => $rows,
            'summary' => [
                'total_employees' => count($rows),
                'active_employees' => $activeCount,
                'total_present_days' => $totalPresent,
                'total_hours_worked' => round($totalHours, 2),
                'total_net_payroll' => round($totalNetPayroll, 2),
            ],
            'filters' => [
                'search' => $search,
                'employee_id' => $employeeId ?: '',
                'department_id' => $departmentId ?: '',
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ];
    }

    /**
     * Profit & Loss Statement: Revenue (Invoices, Store Orders, eBay Orders) vs Expenses (Operating + Payroll).
     */
    public function profitLossReport(Request $request)
    {
        $data = $this->buildProfitLossData($request);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'summary' => $data['summary'],
                'revenues' => $data['revenues'],
                'expenses' => $data['expenses'],
                'expense_categories' => $data['expense_categories'],
                'filters' => $data['filters'],
                'print_url' => route('admin.report.profit-loss.print', $data['filters']),
                'export_url' => route('admin.report.profit-loss.export', $data['filters']),
            ]);
        }

        return view('admin.report.profit-loss', $data);
    }

    public function profitLossPrint(Request $request)
    {
        $data = $this->buildProfitLossData($request);

        return view('admin.report.profit-loss-print', $data);
    }

    public function exportProfitLossReport(Request $request)
    {
        $data = $this->buildProfitLossData($request);
        $filename = 'profit_and_loss_' . $data['filters']['start_date'] . '_to_' . $data['filters']['end_date'] . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['IT Investment Recoveries - Profit & Loss Statement']);
            fputcsv($out, ['Period', $data['filters']['start_date'] . ' to ' . $data['filters']['end_date']]);
            fputcsv($out, []);
            fputcsv($out, ['REVENUE STREAM', 'COUNT', 'AMOUNT ($)']);
            foreach ($data['revenues'] as $rev) {
                fputcsv($out, [$rev['label'], $rev['count'], number_format($rev['amount'], 2, '.', '')]);
            }
            fputcsv($out, ['TOTAL REVENUE', '', number_format($data['summary']['total_revenue'], 2, '.', '')]);
            fputcsv($out, []);
            fputcsv($out, ['EXPENSE CATEGORY', 'COUNT', 'AMOUNT ($)']);
            foreach ($data['expenses'] as $exp) {
                fputcsv($out, [$exp['label'], $exp['count'], number_format($exp['amount'], 2, '.', '')]);
            }
            fputcsv($out, ['TOTAL EXPENSES', '', number_format($data['summary']['total_expenses'], 2, '.', '')]);
            fputcsv($out, []);
            fputcsv($out, ['NET PROFIT / (LOSS)', '', number_format($data['summary']['net_profit'], 2, '.', '')]);
            fputcsv($out, ['PROFIT MARGIN (%)', '', number_format($data['summary']['profit_margin'], 2, '.', '') . '%']);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function buildProfitLossData(Request $request): array
    {
        $startDate = trim((string) $request->input('start_date', '')) ?: now()->startOfMonth()->format('Y-m-d');
        $endDate = trim((string) $request->input('end_date', '')) ?: now()->endOfMonth()->format('Y-m-d');

        // 1. Sales Invoices Revenue
        $invCount = 0;
        $invAmount = 0.0;
        if (Schema::hasTable('sales_invoices')) {
            $inv = DB::table('sales_invoices')
                ->whereNull('deleted_at')
                ->whereNotIn(DB::raw('LOWER(COALESCE(status, ""))'), ['cancelled', 'void', 'draft'])
                ->whereBetween(DB::raw('COALESCE(service_date, DATE(created_at))'), [$startDate, $endDate])
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total), 0) as amt')
                ->first();
            $invCount = (int) ($inv->cnt ?? 0);
            $invAmount = (float) ($inv->amt ?? 0);
        }

        // 2. Storefront Orders Revenue
        $ordCount = 0;
        $ordAmount = 0.0;
        if (Schema::hasTable('orders')) {
            $ord = DB::table('orders')
                ->whereNull('deleted_at')
                ->whereNotIn(DB::raw('LOWER(COALESCE(status, ""))'), ['cancelled', 'refunded'])
                ->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate])
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total), 0) as amt')
                ->first();
            $ordCount = (int) ($ord->cnt ?? 0);
            $ordAmount = (float) ($ord->amt ?? 0);
        }

        // 3. eBay Orders Revenue
        $ebayCount = 0;
        $ebayAmount = 0.0;
        if (Schema::hasTable('ebay_orders')) {
            $ebay = DB::table('ebay_orders')
                ->whereRaw("UPPER(COALESCE(cancel_state, '')) NOT IN ('CANCELED', 'CANCELLED')")
                ->whereBetween(DB::raw('COALESCE(DATE(ebay_created_at), DATE(created_at))'), [$startDate, $endDate])
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total_amount), 0) as amt')
                ->first();
            $ebayCount = (int) ($ebay->cnt ?? 0);
            $ebayAmount = (float) ($ebay->amt ?? 0);
        }

        $revenues = [
            ['key' => 'sales_invoices', 'label' => 'Sales Invoices', 'count' => $invCount, 'amount' => round($invAmount, 2)],
            ['key' => 'store_orders', 'label' => 'Storefront Orders', 'count' => $ordCount, 'amount' => round($ordAmount, 2)],
            ['key' => 'ebay_orders', 'label' => 'eBay Sales', 'count' => $ebayCount, 'amount' => round($ebayAmount, 2)],
        ];
        $totalRevenue = round($invAmount + $ordAmount + $ebayAmount, 2);

        // 4. Operating Expenses grouped by category
        $expenseCategories = [];
        $operatingExpTotal = 0.0;
        $operatingExpCount = 0;
        if (Schema::hasTable('expenses')) {
            $expRows = DB::table('expenses')
                ->whereNull('deleted_at')
                ->whereBetween(DB::raw('COALESCE(date, DATE(created_at))'), [$startDate, $endDate])
                ->selectRaw("COALESCE(NULLIF(TRIM(category), ''), 'General Expense') as cat, COUNT(*) as cnt, COALESCE(SUM(amount), 0) as amt")
                ->groupBy('cat')
                ->orderByDesc('amt')
                ->get();

            foreach ($expRows as $er) {
                $amt = round((float) $er->amt, 2);
                $cnt = (int) $er->cnt;
                $operatingExpTotal += $amt;
                $operatingExpCount += $cnt;
                $expenseCategories[] = [
                    'label' => $er->cat,
                    'count' => $cnt,
                    'amount' => $amt,
                ];
            }
        }

        // 5. HR Payroll Expenses
        $payrollCount = 0;
        $payrollAmount = 0.0;
        if (Schema::hasTable('payrolls')) {
            $pay = DB::table('payrolls')
                ->whereNull('deleted_at')
                ->where('payment_status', '!=', 'Cancelled')
                ->whereBetween('pay_period_start', [$startDate, $endDate])
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(net_salary), 0) as amt')
                ->first();
            $payrollCount = (int) ($pay->cnt ?? 0);
            $payrollAmount = round((float) ($pay->amt ?? 0), 2);
        }

        $expenses = array_merge($expenseCategories, [
            ['label' => 'HR Payroll (Salaries & Wages)', 'count' => $payrollCount, 'amount' => $payrollAmount],
        ]);
        $totalExpenses = round($operatingExpTotal + $payrollAmount, 2);
        $netProfit = round($totalRevenue - $totalExpenses, 2);
        $profitMargin = $totalRevenue > 0 ? round(($netProfit / $totalRevenue) * 100, 2) : 0.0;

        return [
            'revenues' => $revenues,
            'expenses' => $expenses,
            'expense_categories' => $expenseCategories,
            'summary' => [
                'total_revenue' => $totalRevenue,
                'operating_expenses' => round($operatingExpTotal, 2),
                'payroll_expenses' => $payrollAmount,
                'total_expenses' => $totalExpenses,
                'net_profit' => $netProfit,
                'is_profit' => $netProfit >= 0,
                'profit_margin' => $profitMargin,
            ],
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ];
    }

    /**
     * Sales & Accounts Receivable Report (Invoices, Collected, Pending & Overdue).
     */
    public function salesReport(Request $request)
    {
        $data = $this->buildSalesReportData($request);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'invoices' => $data['invoices'],
                'summary' => $data['summary'],
                'filters' => $data['filters'],
                'print_url' => route('admin.report.sales.print', $data['filters']),
                'export_url' => route('admin.report.sales.export', $data['filters']),
            ]);
        }

        $clients = Client::orderBy('name')->get(['id', 'name', 'company']);

        return view('admin.report.sales', array_merge($data, ['clients' => $clients]));
    }

    public function salesReportPrint(Request $request)
    {
        $data = $this->buildSalesReportData($request);

        return view('admin.report.sales-print', $data);
    }

    public function exportSalesReport(Request $request)
    {
        $data = $this->buildSalesReportData($request);
        $filename = 'sales_receivables_' . $data['filters']['start_date'] . '_to_' . $data['filters']['end_date'] . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Invoice #', 'Date', 'Due Date', 'Customer', 'Company', 'Subtotal ($)', 'Tax ($)', 'Total ($)', 'Status', 'Payment Method']);
            foreach ($data['invoices'] as $inv) {
                fputcsv($out, [
                    $inv['invoice_number'],
                    $inv['service_date'],
                    $inv['due_date'],
                    $inv['customer_name'],
                    $inv['customer_company'],
                    number_format($inv['subtotal'], 2, '.', ''),
                    number_format($inv['tax_amount'], 2, '.', ''),
                    number_format($inv['total'], 2, '.', ''),
                    $inv['display_status'],
                    $inv['payment_method'],
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function buildSalesReportData(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));
        $clientId = $request->filled('client_id') ? (int) $request->input('client_id') : null;
        $status = strtolower(trim((string) $request->input('status', '')));
        $startDate = trim((string) $request->input('start_date', '')) ?: now()->startOfMonth()->format('Y-m-d');
        $endDate = trim((string) $request->input('end_date', '')) ?: now()->endOfMonth()->format('Y-m-d');

        $query = DB::table('sales_invoices')
            ->whereNull('deleted_at')
            ->whereBetween(DB::raw('COALESCE(service_date, DATE(created_at))'), [$startDate, $endDate]);

        if ($clientId) {
            $query->where('client_id', $clientId);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_company', 'like', "%{$search}%")
                  ->orWhere('customer_email', 'like', "%{$search}%");
            });
        }
        if ($status === 'overdue') {
            $query->whereRaw("LOWER(COALESCE(status, '')) NOT IN ('paid', 'cancelled', 'void')")
                  ->whereNotNull('due_date')
                  ->where('due_date', '<', now()->format('Y-m-d'));
        } elseif ($status === 'pending') {
            $query->whereRaw("LOWER(COALESCE(status, '')) NOT IN ('paid', 'cancelled', 'void')");
        } elseif ($status !== '') {
            $query->whereRaw('LOWER(COALESCE(status, "")) = ?', [$status]);
        }

        $rows = $query->orderByDesc('id')->get([
            'id', 'invoice_number', 'service_date', 'due_date',
            'customer_name', 'customer_company', 'customer_email',
            'subtotal', 'tax_amount', 'total', 'status', 'payment_method', 'created_at',
        ]);

        $today = now()->format('Y-m-d');
        $totalBilled = 0.0;
        $totalCollected = 0.0;
        $totalPending = 0.0;
        $overdueAmount = 0.0;
        $overdueCount = 0;

        $invoices = $rows->map(function ($r) use ($today, &$totalBilled, &$totalCollected, &$totalPending, &$overdueAmount, &$overdueCount) {
            $stLower = strtolower((string) ($r->status ?: 'pending'));
            $isPaid = $stLower === 'paid';
            $isCancelled = in_array($stLower, ['cancelled', 'void'], true);
            $isOverdue = !$isPaid && !$isCancelled && !empty($r->due_date) && $r->due_date < $today;
            $amt = round((float) ($r->total ?? 0), 2);

            if (!$isCancelled) {
                $totalBilled += $amt;
                if ($isPaid) {
                    $totalCollected += $amt;
                } else {
                    $totalPending += $amt;
                    if ($isOverdue) {
                        $overdueCount++;
                        $overdueAmount += $amt;
                    }
                }
            }

            return [
                'id' => $r->id,
                'invoice_number' => $r->invoice_number ?: ('INV-' . $r->id),
                'service_date' => $r->service_date ?: date('Y-m-d', strtotime($r->created_at)),
                'due_date' => $r->due_date ?: '-',
                'customer_name' => $r->customer_name ?: '-',
                'customer_company' => $r->customer_company ?: '-',
                'subtotal' => round((float) ($r->subtotal ?? 0), 2),
                'tax_amount' => round((float) ($r->tax_amount ?? 0), 2),
                'total' => $amt,
                'status' => $r->status ?: 'Pending',
                'display_status' => $isOverdue ? 'Overdue' : ucfirst($r->status ?: 'Pending'),
                'is_paid' => $isPaid,
                'is_overdue' => $isOverdue,
                'payment_method' => $r->payment_method ?: '-',
                'view_url' => route('admin.sales.invoices.show', $r->id),
            ];
        })->values()->all();

        return [
            'invoices' => $invoices,
            'summary' => [
                'total_invoices' => count($invoices),
                'total_billed' => round($totalBilled, 2),
                'total_collected' => round($totalCollected, 2),
                'total_pending' => round($totalPending, 2),
                'overdue_count' => $overdueCount,
                'overdue_amount' => round($overdueAmount, 2),
            ],
            'filters' => [
                'search' => $search,
                'client_id' => $clientId ?: '',
                'status' => $status,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ];
    }

    /**
     * NIST Data Destruction & Universal Waste Compliance Certificate Report.
     */
    public function complianceReport(Request $request)
    {
        $data = $this->buildComplianceReportData($request);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'records' => $data['records'],
                'summary' => $data['summary'],
                'filters' => $data['filters'],
                'print_url' => route('admin.report.compliance.print', $data['filters']),
                'export_url' => route('admin.report.compliance.export', $data['filters']),
            ]);
        }

        $clients = Client::orderBy('name')->get(['id', 'name', 'company']);

        return view('admin.report.compliance', array_merge($data, ['clients' => $clients]));
    }

    public function complianceReportPrint(Request $request)
    {
        $data = $this->buildComplianceReportData($request);
        $client = !empty($data['filters']['client_id']) ? Client::find($data['filters']['client_id']) : null;

        return view('admin.report.compliance-print', array_merge($data, ['selectedClient' => $client]));
    }

    public function exportComplianceReport(Request $request)
    {
        $data = $this->buildComplianceReportData($request);
        $filename = 'compliance_destruction_ewaste_' . $data['filters']['start_date'] . '_to_' . $data['filters']['end_date'] . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Stream', 'Date', 'Client / Vendor', 'Pallet Barcode', 'Item Name / Model', 'Category', 'Serial / Barcode', 'Qty', 'Weight (lbs)', 'Status']);
            foreach ($data['records'] as $r) {
                fputcsv($out, [
                    $r['stream'],
                    $r['date'],
                    $r['client_name'],
                    $r['pallet_number'],
                    $r['name'],
                    $r['category'],
                    $r['serial_barcode'],
                    $r['quantity'],
                    number_format($r['weight'], 2, '.', ''),
                    $r['status'],
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function buildComplianceReportData(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));
        $clientId = $request->filled('client_id') ? (int) $request->input('client_id') : null;
        $stream = trim((string) $request->input('stream', 'all'));
        $startDate = trim((string) $request->input('start_date', '')) ?: now()->startOfMonth()->format('Y-m-d');
        $endDate = trim((string) $request->input('end_date', '')) ?: now()->endOfMonth()->format('Y-m-d');

        $records = [];
        $nistCount = 0;
        $nistQty = 0;
        $ewasteCount = 0;
        $ewasteWeight = 0.0;
        $totalWeight = 0.0;

        $tables = [];
        if ($stream === 'all' || $stream === 'nist') {
            $tables['data_destruction_items'] = 'NIST / Data Destruction';
        }
        if ($stream === 'all' || $stream === 'ewaste') {
            $tables['universal_waste_items'] = 'Universal Waste / E-Waste';
        }

        foreach ($tables as $table => $label) {
            if (!Schema::hasTable($table)) continue;

            $q = DB::table("{$table} as i")
                ->leftJoin('pallets as p', function ($join) {
                    $join->on('i.pallet_id', '=', 'p.id')
                         ->orOn('i.pallet_number', '=', 'p.barcode_number');
                })
                ->leftJoin('clients as c', 'p.client_id', '=', 'c.id')
                ->whereNull('i.deleted_at')
                ->whereBetween(DB::raw('DATE(i.created_at)'), [$startDate, $endDate]);

            if ($clientId) {
                $q->where('p.client_id', $clientId);
            }
            if ($search !== '') {
                $q->where(function ($sq) use ($search) {
                    $sq->where('i.name', 'like', "%{$search}%")
                       ->orWhere('i.serial_number', 'like', "%{$search}%")
                       ->orWhere('i.barcode', 'like', "%{$search}%")
                       ->orWhere('i.pallet_number', 'like', "%{$search}%");
                });
            }

            $rows = $q->orderByDesc('i.id')->get([
                'i.id', 'i.name', 'i.brand', 'i.model', 'i.category',
                'i.serial_number', 'i.barcode', 'i.pallet_number',
                'i.quantity', 'i.weight', 'i.status', 'i.created_at',
                'c.name as client_name',
            ]);

            foreach ($rows as $r) {
                $qty = max(1, (int) ($r->quantity ?? 1));
                $wt = (float) ($r->weight ?? 0);
                $totalWeight += $wt;

                if ($table === 'data_destruction_items') {
                    $nistCount++;
                    $nistQty += $qty;
                } else {
                    $ewasteCount++;
                    $ewasteWeight += $wt;
                }

                $records[] = [
                    'stream' => $label,
                    'is_nist' => $table === 'data_destruction_items',
                    'date' => $r->created_at ? date('M d, Y', strtotime($r->created_at)) : '-',
                    'client_name' => $r->client_name ?: '-',
                    'pallet_number' => $r->pallet_number ?: '-',
                    'name' => $r->name ?: trim(($r->brand ?? '') . ' ' . ($r->model ?? '')) ?: 'Item #' . $r->id,
                    'category' => $r->category ?: '-',
                    'serial_barcode' => $r->serial_number ?: ($r->barcode ?: '-'),
                    'quantity' => $qty,
                    'weight' => round($wt, 2),
                    'status' => $r->status ?: 'Processed',
                ];
            }
        }

        return [
            'records' => $records,
            'summary' => [
                'total_items' => count($records),
                'nist_count' => $nistCount,
                'nist_qty' => $nistQty,
                'ewaste_count' => $ewasteCount,
                'ewaste_weight' => round($ewasteWeight, 2),
                'total_weight' => round($totalWeight, 2),
            ],
            'filters' => [
                'search' => $search,
                'client_id' => $clientId ?: '',
                'stream' => $stream,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ];
    }

    /**
     * eBay Sales & Profit Report (Fulfillment Orders + Finances API Fees).
     */
    public function ebaySalesReport(Request $request)
    {
        $data = $this->buildEbaySalesData($request);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'rows' => $data['rows'],
                'summary' => $data['summary'],
                'finances_note' => $data['finances_note'],
                'filters' => $data['filters'],
                'print_url' => route('admin.report.ebay-sales.print', $data['filters']),
                'export_url' => route('admin.report.ebay-sales.export', $data['filters']),
            ]);
        }

        return view('admin.report.ebay-sales', $data);
    }

    /**
     * Sync latest sold orders & fees directly from eBay API.
     */
    public function syncEbaySalesApi(Request $request)
    {
        try {
            $syncService = app(\App\Services\Ebay\EbayOrderSyncService::class);
            $startDate = trim((string) $request->input('start_date', '')) ?: now()->startOfMonth()->format('Y-m-d');
            $endDate = trim((string) $request->input('end_date', '')) ?: now()->endOfMonth()->format('Y-m-d');

            $days = max(7, min(90, (int) \Carbon\Carbon::parse($startDate)->diffInDays(now()) + 2));
            $accessToken = $syncService->getUserAccessToken();
            $orders = $syncService->fetchOrdersByDateRange($accessToken, $startDate, $endDate, 200, 15);

            if (empty($orders)) {
                $refreshToken = $syncService->getRefreshToken();
                if (!empty($refreshToken)) {
                    $orders = $syncService->fetchOrdersFromTradingApi($accessToken, $days);
                }
            }

            $processedResult = $syncService->processOrders($orders, false);

            // Also fetch eBay Finances API fees if scope is authorized
            $finances = $syncService->fetchFinancesTransactions($accessToken, $startDate, $endDate);
            if ($finances['success'] && !empty($finances['fees_by_order'])) {
                \Illuminate\Support\Facades\Cache::put(
                    "ebay_finances_fees_{$startDate}_{$endDate}",
                    $finances['fees_by_order'],
                    now()->addMinutes(15)
                );
            }

            return response()->json([
                'success' => true,
                'fetched_orders' => count($orders),
                'processed' => $processedResult['processed'] ?? count($orders),
                'finances_synced' => (bool) ($finances['success'] ?? false),
                'finances_message' => $finances['message'] ?? '',
                'message' => 'Synced ' . count($orders) . ' eBay order(s) from eBay API.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'eBay API Sync failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function ebaySalesReportPrint(Request $request)
    {
        $data = $this->buildEbaySalesData($request);

        return view('admin.report.ebay-sales-print', $data);
    }

    public function exportEbaySalesReport(Request $request)
    {
        $data = $this->buildEbaySalesData($request);
        $filename = 'ebay_sales_profit_' . $data['filters']['start_date'] . '_to_' . $data['filters']['end_date'] . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['eBay Order #', 'Date', 'Buyer', 'Product Title', 'SKU', 'Qty Sold', 'Unit Price ($)', 'Total Sale ($)', 'Est. Cost ($)', 'eBay Fee ($)', 'Net Profit ($)', 'Status']);
            foreach ($data['rows'] as $r) {
                fputcsv($out, [
                    $r['ebay_order_id'],
                    $r['order_date'],
                    $r['buyer_name'] ?: $r['buyer_username'],
                    $r['title'],
                    $r['sku'],
                    $r['quantity'],
                    number_format($r['unit_price'], 2, '.', ''),
                    number_format($r['total_price'], 2, '.', ''),
                    number_format($r['est_cost'], 2, '.', ''),
                    number_format($r['ebay_fee'], 2, '.', ''),
                    number_format($r['net_profit'], 2, '.', ''),
                    $r['status'],
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function buildEbaySalesData(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));
        $status = trim((string) $request->input('status', 'active'));
        $startDate = trim((string) $request->input('start_date', '')) ?: now()->startOfMonth()->format('Y-m-d');
        $endDate = trim((string) $request->input('end_date', '')) ?: now()->endOfMonth()->format('Y-m-d');

        $feesByOrder = \Illuminate\Support\Facades\Cache::get("ebay_finances_fees_{$startDate}_{$endDate}", []);
        $financesNote = !empty($feesByOrder)
            ? 'Live eBay Finances API fees applied.'
            : 'Click "Sync from eBay API" to pull latest orders & eBay fees.';

        $rows = [];
        $orderIdsSeen = [];
        $unitsSold = 0;
        $grossSales = 0.0;
        $totalCost = 0.0;
        $totalFees = 0.0;

        if (Schema::hasTable('ebay_orders') && Schema::hasTable('ebay_order_line_items')) {
            $q = DB::table('ebay_order_line_items as li')
                ->join('ebay_orders as o', 'li.ebay_order_id', '=', 'o.ebay_order_id')
                ->leftJoin('inventories as inv', 'li.inventory_id', '=', 'inv.id')
                ->whereBetween(DB::raw('COALESCE(DATE(o.ebay_created_at), DATE(o.created_at))'), [$startDate, $endDate]);

            if ($status === 'active') {
                $q->whereRaw("UPPER(COALESCE(o.cancel_state, '')) NOT IN ('CANCELED', 'CANCELLED')");
            } elseif ($status === 'cancelled') {
                $q->whereRaw("UPPER(COALESCE(o.cancel_state, '')) IN ('CANCELED', 'CANCELLED')");
            }

            if ($search !== '') {
                $q->where(function ($sq) use ($search) {
                    $sq->where('o.ebay_order_id', 'like', "%{$search}%")
                       ->orWhere('o.buyer_username', 'like', "%{$search}%")
                       ->orWhere('o.raw_data', 'like', "%{$search}%")
                       ->orWhere('li.title', 'like', "%{$search}%")
                       ->orWhere('li.sku', 'like', "%{$search}%")
                       ->orWhere('li.legacy_item_id', 'like', "%{$search}%");
                });
            }

            $dbRows = $q->orderByDesc('o.ebay_created_at')
                ->orderByDesc('li.id')
                ->get([
                    'o.ebay_order_id',
                    'o.buyer_username',
                    'o.raw_data',
                    'o.order_payment_status',
                    'o.order_fulfillment_status',
                    'o.cancel_state',
                    'o.total_amount as order_total',
                    'o.ebay_created_at',
                    'o.created_at as order_created_at',
                    'li.title',
                    'li.sku',
                    'li.legacy_item_id',
                    'li.quantity_purchased',
                    'li.unit_price',
                    'li.total_price',
                    'inv.estimated_value as inv_cost',
                ]);

            $orderFeeApplied = [];
            foreach ($dbRows as $r) {
                $qty = max(1, (int) ($r->quantity_purchased ?? 1));
                $unitPrice = (float) ($r->unit_price ?? 0);
                $lineTotal = (float) ($r->total_price ?: ($unitPrice * $qty));
                $estCost = round(((float) ($r->inv_cost ?? 0)) * $qty, 2);

                $orderFee = 0.0;
                if (!isset($orderFeeApplied[$r->ebay_order_id]) && isset($feesByOrder[$r->ebay_order_id])) {
                    $orderFee = (float) $feesByOrder[$r->ebay_order_id];
                    $orderFeeApplied[$r->ebay_order_id] = true;
                }

                $netProfit = round($lineTotal - $estCost - $orderFee, 2);
                $isCancelled = in_array(strtoupper((string) ($r->cancel_state ?? '')), ['CANCELED', 'CANCELLED'], true);

                $orderIdsSeen[$r->ebay_order_id] = true;
                if (!$isCancelled) {
                    $unitsSold += $qty;
                    $grossSales += $lineTotal;
                    $totalCost += $estCost;
                    $totalFees += $orderFee;
                }

                $rawData = is_string($r->raw_data ?? null)
                    ? json_decode($r->raw_data, true)
                    : (is_array($r->raw_data ?? null) ? $r->raw_data : []);
                $buyerName = trim((string) (
                    $rawData['fulfillmentStartInstructions'][0]['shippingStep']['shipTo']['fullName']
                    ?? $rawData['fulfillmentStartPlans'][0]['shippingStep']['shipTo']['fullName']
                    ?? $rawData['buyer']['buyerRegistrationAddress']['fullName']
                    ?? ''
                ));

                $rawSoldAt = $rawData['creationDate'] ?? null;
                $tz = config('app.timezone', 'America/Denver');
                if (!empty($rawSoldAt)) {
                    $orderDate = \Carbon\Carbon::parse($rawSoldAt)->setTimezone($tz)->format('M d, Y');
                } elseif (!empty($r->ebay_created_at)) {
                    $orderDate = \Carbon\Carbon::parse($r->ebay_created_at, 'UTC')->setTimezone($tz)->format('M d, Y');
                } elseif (!empty($r->order_created_at)) {
                    $orderDate = \Carbon\Carbon::parse($r->order_created_at)->setTimezone($tz)->format('M d, Y');
                } else {
                    $orderDate = '-';
                }

                $rows[] = [
                    'ebay_order_id' => $r->ebay_order_id,
                    'order_date' => $orderDate,
                    'buyer_name' => $buyerName,
                    'buyer_username' => $r->buyer_username ?: '-',
                    'title' => $r->title ?: 'eBay Listing',
                    'sku' => $r->sku ?: ($r->legacy_item_id ?: '-'),
                    'quantity' => $qty,
                    'unit_price' => round($unitPrice, 2),
                    'total_price' => round($lineTotal, 2),
                    'est_cost' => $estCost,
                    'ebay_fee' => round($orderFee, 2),
                    'net_profit' => $netProfit,
                    'is_cancelled' => $isCancelled,
                    'status' => $isCancelled ? 'Cancelled' : ($r->order_fulfillment_status ?: ($r->order_payment_status ?: 'Paid')),
                ];
            }
        }

        $netProfitTotal = round($grossSales - $totalCost - $totalFees, 2);

        return [
            'rows' => $rows,
            'finances_note' => $financesNote,
            'summary' => [
                'total_orders' => count($orderIdsSeen),
                'units_sold' => $unitsSold,
                'gross_sales' => round($grossSales, 2),
                'total_cost' => round($totalCost, 2),
                'total_fees' => round($totalFees, 2),
                'net_profit' => $netProfitTotal,
            ],
            'filters' => [
                'search' => $search,
                'status' => $status,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ];
    }
}