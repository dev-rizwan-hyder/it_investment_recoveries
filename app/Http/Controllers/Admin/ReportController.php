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
        if ($startDate === '') {
            $startDate = now()->startOfMonth()->format('Y-m-d');
        }
        if ($endDate === '') {
            $endDate = now()->endOfMonth()->format('Y-m-d');
        }

        $selectedClient = $selectedClientId ? $clients->firstWhere('id', $selectedClientId) : null;
        $reportData = $selectedClient
            ? $this->buildVendorPalletData($selectedClient->id, $startDate, $endDate)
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
                'pallets' => $reportData['pallets']->values(),
                'summary' => $reportData['summary'],
                'export_url' => $selectedClient
                    ? route('admin.report.vendor.export', ['client_id' => $selectedClient->id, 'start_date' => $startDate, 'end_date' => $endDate])
                    : null,
            ]);
        }

        return view('admin.report.vendor', [
            'clients' => $clients,
            'selectedClient' => $selectedClient,
            'selectedClientId' => $selectedClientId,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'pallets' => $reportData['pallets'],
            'summary' => $reportData['summary'],
        ]);
    }

    /**
     * AJAX endpoint: return all items inside a specific pallet for the popup modal.
     */
    public function vendorPalletItems(Pallet $pallet)
    {
        $items = $this->fetchItemsForPallet($pallet);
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
    public function vendorPalletPrint(Pallet $pallet)
    {
        $pallet->load('client');
        $items = $this->fetchItemsForPallet($pallet);
        $totalQty = array_sum(array_column($items, 'quantity'));
        $totalWeight = array_sum(array_column($items, 'weight'));
        $totalValue = array_sum(array_column($items, 'total_price'));

        return view('admin.report.vendor-pallet-print', [
            'pallet' => $pallet,
            'client' => $pallet->client,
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

        $reportData = $this->buildVendorPalletData($client->id, $startDate, $endDate);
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

    private function buildVendorPalletData(int $clientId, ?string $startDate, ?string $endDate): array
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
            'data_destruction_items' => 'NIST / Data',
            'universal_waste_items' => 'Universal Waste',
        ];

        foreach ($streamTables as $table => $label) {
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

        if (Schema::hasTable('repair_entries') && !empty($barcodes)) {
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

        if (Schema::hasTable('inventories') && !empty($barcodes)) {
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

        $enriched = $pallets->map(function ($p) use ($statsByBarcode, &$totalPalletQty, &$totalItemsQty, &$totalWeight, &$totalValue) {
            $st = $statsByBarcode[$p->barcode_number] ?? ['items_count' => 0, 'items_qty' => 0, 'total_value' => 0.0, 'streams' => []];
            $estQty = (int) ($p->estimated_count ?? 0);
            $weight = (float) ($p->net_weight ?? $p->gross_weight ?? 0);

            $totalPalletQty += $estQty;
            $totalItemsQty += $st['items_qty'];
            $totalWeight += $weight;
            $totalValue += $st['total_value'];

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
                'formatted_date' => optional($p->created_at)->format('M d, Y') ?: '-',
            ];
        });

        return [
            'pallets' => $enriched,
            'summary' => [
                'total_pallets' => $enriched->count(),
                'total_pallet_qty' => $totalPalletQty,
                'total_items_qty' => $totalItemsQty,
                'total_weight' => round($totalWeight, 2),
                'total_value' => round($totalValue, 2),
            ],
        ];
    }

    private function fetchItemsForPallet(Pallet $pallet): array
    {
        $items = [];
        $palletId = $pallet->id;
        $barcode = $pallet->barcode_number;

        $streamTables = [
            'refurbishing_items' => 'Refurbishing',
            'ecommerce_items' => 'E-commerce',
            'it_assets_items' => 'IT Assets',
            'data_destruction_items' => 'NIST / Data',
            'universal_waste_items' => 'Universal Waste',
        ];

        foreach ($streamTables as $table => $label) {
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

        if (Schema::hasTable('repair_entries') && !empty($barcode)) {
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

        if (Schema::hasTable('inventories') && !empty($barcode)) {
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
}