<?php

namespace App\Services\Ai;

use App\Models\Client;
use App\Models\Holiday;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\SalesInvoice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminAiAssistantService
{
    private const CACHE_PREFIX = 'admin_ai_pending_action_';

    public function isEnabled(): bool
    {
        $path = storage_path('app/ai_assistant_state.json');
        if (! is_file($path)) {
            return true;
        }
        $data = json_decode((string) @file_get_contents($path), true);

        return (bool) ($data['enabled'] ?? true);
    }

    public function setEnabled(bool $enabled): bool
    {
        $path = storage_path('app/ai_assistant_state.json');
        @file_put_contents($path, json_encode(['enabled' => $enabled, 'updated_at' => now()->toIso8601String()]));

        return $enabled;
    }

    /**
     * Identify a physical product/device from a camera frame or uploaded photo using Gemini Vision.
     *
     * @return array<string, mixed>
     */
    public function identifyProductFromImage(string $base64Image, string $mimeType = 'image/jpeg', string $extraNotes = ''): array
    {
        if (! $this->isEnabled()) {
            throw new \RuntimeException('AI Assistant is currently turned OFF. Switch AI ON to scan items.');
        }

        $apiKey = trim((string) config('services.gemini.api_key'));
        if ($apiKey === '') {
            throw new \RuntimeException('GEMINI_API_KEY is not configured in .env.');
        }

        $model = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite')) ?: 'gemini-3.5-flash-lite';

        // Strip data URI prefix if sent from canvas/file reader
        if (str_contains($base64Image, ',')) {
            $base64Image = substr($base64Image, strpos($base64Image, ',') + 1);
        }

        $prompt = 'You are an expert ITAD (IT Asset Disposition) & Electronics Recycling Hardware Identifier. '
            . 'Step 1: Read EVERY visible character on stickers, labels, ports, silkscreen text, FCC IDs, P/N, FRU, Service Tags, and logos'
            . ($extraNotes !== '' ? " (Worker note: {$extraNotes})" : '')
            . '. Step 2: Do NOT hallucinate model numbers—only state exact model/part numbers you can clearly read or unambiguously identify from hardware design. '
            . 'Return ONLY valid JSON with these exact keys: '
            . '{"product_name": string, "brand": string, "model_number": string, "part_number": string, "category": string, '
            . '"suggested_ebay_title": string (<=80 chars SEO eBay title with brand, model, key spec), '
            . '"condition_guess": string (e.g. "Used - Needs Testing", "For Parts / Not Working", "Refurbishable"), '
            . '"what_it_is": string (2-3 clear sentences explaining what this device is, what system it belongs to, and what it does), '
            . '"key_specs": array of short strings (ports, wattage, capacity, CPU/RAM/interface if visible or known for that exact model), '
            . '"visible_text_or_serials": string (exact text/serials/FCC ID read from the item), '
            . '"recommended_stream": one of ["Refurb / E-commerce", "IT Assets", "NIST / Data Destruction", "Repair", "Universal Waste"], '
            . '"scrap_classification": string (e.g. "Reusable IT Asset", "High-Grade PCB / Gold Finger", "Power Supply / Copper", "Aluminum/Steel Chassis", "Battery / Hazardous"), '
            . '"estimated_resale_usd": string (realistic eBay used/parts range e.g. "$35 - $65" or "Scrap Only ~$2/lb"), '
            . '"recycling_notes": string (data-bearing storage, CMOS/Li-Ion battery, or hazmat handling notes), '
            . '"confidence": one of ["High", "Medium", "Low"]}.';

        $payload = [
            'contents' => [[
                'role' => 'user',
                'parts' => [
                    ['text' => $prompt],
                    ['inlineData' => ['mimeType' => $mimeType, 'data' => $base64Image]],
                ],
            ]],
            'generationConfig' => [
                'temperature' => 0.05,
                'responseMimeType' => 'application/json',
            ],
        ];

        $res = $this->callGemini($apiKey, $model, $payload);
        $rawText = (string) ($res['candidates'][0]['content']['parts'][0]['text'] ?? '');
        $cleaned = preg_replace('/^```json\s*|\s*```$/i', '', trim($rawText));
        $decoded = json_decode((string) $cleaned, true);

        if (! is_array($decoded)) {
            return [
                'product_name' => 'Unidentified Item',
                'brand' => 'Unknown',
                'model_number' => '-',
                'part_number' => '-',
                'category' => 'General Electronics',
                'suggested_ebay_title' => '-',
                'condition_guess' => 'Needs Inspection',
                'what_it_is' => trim($rawText) ?: 'Could not parse structured details from image. Try a closer shot of the label/model sticker.',
                'key_specs' => [],
                'visible_text_or_serials' => '-',
                'recommended_stream' => 'Refurb / E-commerce',
                'scrap_classification' => 'Needs Manual Sort',
                'estimated_resale_usd' => 'N/A',
                'recycling_notes' => 'Inspect manually for batteries or data storage.',
                'confidence' => 'Low',
                'inventory_match' => ['count' => 0, 'avg_price' => null],
            ];
        }

        // Cross-check local Inventory DB for matching model/brand/name
        $matchQuery = trim((string) ($decoded['model_number'] ?? ''));
        if ($matchQuery === '' || $matchQuery === '-' || strlen($matchQuery) < 3) {
            $matchQuery = trim((string) ($decoded['product_name'] ?? ''));
        }
        $invMatch = ['count' => 0, 'avg_price' => null];
        if ($matchQuery !== '' && Schema::hasTable('inventories')) {
            $invQ = Inventory::where(function ($q) use ($matchQuery) {
                $q->where('model', 'like', "%{$matchQuery}%")
                    ->orWhere('name', 'like', "%{$matchQuery}%");
            });
            $cnt = (clone $invQ)->count();
            if ($cnt > 0) {
                $avg = (float) (clone $invQ)->where('estimated_value', '>', 0)->avg('estimated_value');
                $invMatch = ['count' => $cnt, 'avg_price' => $avg > 0 ? round($avg, 2) : null];
            }
        }
        $decoded['inventory_match'] = $invMatch;

        return $decoded;
    }

    /**
     * Send a message (plus recent history) to Google Gemini with safe tool declarations.
     *
     * @return array{reply: string, pending_action: ?array}
     */
    public function chat(string $message, array $history = []): array
    {
        if (! $this->isEnabled()) {
            throw new \RuntimeException('AI Assistant is currently turned OFF. Switch it ON to continue.');
        }

        $apiKey = trim((string) config('services.gemini.api_key'));
        if ($apiKey === '') {
            throw new \RuntimeException('GEMINI_API_KEY is not configured in .env yet.');
        }

        $model = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite')) ?: 'gemini-3.5-flash-lite';
        $contents = [];

        foreach (array_slice($history, -10) as $turn) {
            $role = ($turn['role'] ?? 'user') === 'model' ? 'model' : 'user';
            $text = trim((string) ($turn['text'] ?? ''));
            if ($text !== '') {
                $contents[] = ['role' => $role, 'parts' => [['text' => $text]]];
            }
        }
        $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

        $pendingAction = null;

        // Up to 4 tool-call round trips
        for ($step = 0; $step < 4; $step++) {
            $payload = [
                'systemInstruction' => [
                    'parts' => [[
                        'text' => 'You are the secure AI Operations Assistant for IT Investment Recoveries ERP. '
                            . 'Current date: ' . now(config('hr.timezone', 'America/Denver'))->format('Y-m-d (l)') . '. '
                            . 'Module-to-Tool Guide (ALWAYS pick the exact tool for the module asked): '
                            . '- Refurb/E-commerce Intake / Refurb / E-commerce page (folders, images, total items/quantity, marked/done, sold, laptop folders): ALWAYS use get_refurb_ecommerce_stats. '
                            . '- Receiving Intake Pallets & Shipment Intakes: use query_pallets_and_shipments. '
                            . '- Processing/Intake DB items (IT Assets, NIST/Data Destruction, Universal Waste, Repair, Refurbish/Ecommerce DB rows): use query_intake_streams. '
                            . '- Main Inventory stock, prices, barcodes: use search_inventory. '
                            . '- Invoices & Expenses: use query_invoices_and_expenses. '
                            . '- Store & eBay Sales Reports / Orders: use get_sales_report / search_orders. '
                            . '- Clients / Vendors: use search_clients. '
                            . '- HR (Employees, Square links, Attendance, Holidays, Payrolls, Leaves): use get_hr_summary / query_hr_details. '
                            . '- Overall KPIs: use get_dashboard_summary. '
                            . 'Rules: (1) Only report exact numbers returned by tools; never guess counts. '
                            . '(2) NEVER claim you can delete, drop, truncate, or wipe any database, table, or record; politely refuse destructive requests. '
                            . '(3) For any create/update request, call propose_* so the admin confirms before saving. '
                            . '(4) Reply concisely in clear, professional English.',
                    ]],
                ],
                'contents' => $contents,
                'tools' => [['functionDeclarations' => $this->toolDeclarations()]],
                'generationConfig' => ['temperature' => 0.2],
            ];

            $response = $this->callGemini($apiKey, $model, $payload);
            $candidate = $response['candidates'][0]['content'] ?? null;
            $parts = $candidate['parts'] ?? [];

            $functionCalls = [];
            $textReply = '';
            foreach ($parts as $part) {
                if (isset($part['functionCall'])) {
                    $functionCalls[] = $part['functionCall'];
                } elseif (isset($part['text'])) {
                    $textReply .= $part['text'];
                }
            }

            if (empty($functionCalls)) {
                return [
                    'reply' => trim($textReply) ?: 'Done.',
                    'pending_action' => $pendingAction,
                ];
            }

            // Ensure empty functionCall.args serializes as {} instead of [] in JSON
            $normalizedParts = array_map(function ($part) {
                if (isset($part['functionCall']) && array_key_exists('args', $part['functionCall']) && $part['functionCall']['args'] === []) {
                    $part['functionCall']['args'] = new \stdClass();
                }

                return $part;
            }, $parts);

            $contents[] = ['role' => 'model', 'parts' => $normalizedParts];
            $toolResponses = [];

            foreach ($functionCalls as $call) {
                $name = (string) ($call['name'] ?? '');
                $args = is_array($call['args'] ?? null) ? $call['args'] : [];
                $result = $this->executeTool($name, $args);

                if (isset($result['pending_action'])) {
                    $pendingAction = $result['pending_action'];
                }

                $respPayload = [
                    'name' => $name,
                    'response' => $result,
                ];
                if (! empty($call['id'])) {
                    $respPayload['id'] = $call['id'];
                }
                $toolResponses[] = ['functionResponse' => $respPayload];
            }

            $contents[] = ['role' => 'user', 'parts' => $toolResponses];
        }

        // Force a final text synthesis from gathered tool outputs
        $finalRes = $this->callGemini($apiKey, $model, [
            'systemInstruction' => [
                'parts' => [[
                    'text' => 'Summarize the tool results clearly and concisely in plain text with exact numbers. Do not call any more tools.',
                ]],
            ],
            'contents' => $contents,
            'toolConfig' => ['functionCallingConfig' => ['mode' => 'NONE']],
            'generationConfig' => ['temperature' => 0.2],
        ]);
        $finalParts = $finalRes['candidates'][0]['content']['parts'] ?? [];
        $finalText = collect($finalParts)->pluck('text')->filter()->implode("\n");

        return [
            'reply' => trim($finalText) ?: 'I completed the lookup, but no matching summary was returned.',
            'pending_action' => $pendingAction,
        ];
    }

    /**
     * Execute a previously proposed write action after explicit user confirmation.
     *
     * @return array{success: bool, message: string, record?: array}
     */
    public function confirmAction(string $actionToken): array
    {
        if (! $this->isEnabled()) {
            throw new \RuntimeException('AI Assistant is currently turned OFF.');
        }

        $key = self::CACHE_PREFIX . $actionToken;
        $pending = Cache::pull($key);

        if (! $pending || (int) ($pending['user_id'] ?? 0) !== (int) Auth::id()) {
            throw new \RuntimeException('This action expired or does not belong to your session.');
        }

        $type = $pending['type'] ?? '';
        $data = $pending['payload'] ?? [];

        Log::info('AI Assistant confirmed write action', [
            'user_id' => Auth::id(),
            'type' => $type,
            'payload' => $data,
        ]);

        return match ($type) {
            'create_client' => $this->commitCreateClient($data),
            'update_inventory' => $this->commitUpdateInventory($data),
            'create_holiday' => $this->commitCreateHoliday($data),
            default => throw new \RuntimeException('Unsupported AI action type.'),
        };
    }

    private function commitCreateClient(array $data): array
    {
        $email = trim((string) ($data['email'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));

        if ($email !== '' && Client::whereRaw('LOWER(TRIM(email)) = ?', [mb_strtolower($email)])->exists()) {
            throw new \RuntimeException("A client with email '{$email}' already exists.");
        }
        if ($phone !== '' && Client::where('phone', $phone)->exists()) {
            throw new \RuntimeException("A client with phone '{$phone}' already exists.");
        }

        $client = Client::create([
            'name' => trim((string) $data['name']),
            'email' => $email !== '' ? $email : null,
            'phone' => $phone !== '' ? $phone : null,
            'company' => trim((string) ($data['company'] ?? '')) ?: null,
            'address' => trim((string) ($data['address'] ?? '')) ?: null,
        ]);

        return [
            'success' => true,
            'message' => "Client '{$client->name}' (ID #{$client->id}) created successfully.",
            'record' => ['id' => $client->id, 'name' => $client->name],
        ];
    }

    private function commitUpdateInventory(array $data): array
    {
        $inv = Inventory::findOrFail((int) $data['id']);
        $updates = [];

        if (isset($data['estimated_value'])) {
            $updates['estimated_value'] = max(0, round((float) $data['estimated_value'], 2));
        }
        if (isset($data['quantity'])) {
            $updates['quantity'] = max(0, (int) $data['quantity']);
        }
        if (! empty($data['status'])) {
            $updates['status'] = trim((string) $data['status']);
        }
        if (! empty($data['location'])) {
            $updates['put_away_location'] = trim((string) $data['location']);
        }

        if (empty($updates)) {
            throw new \RuntimeException('No valid fields provided to update.');
        }

        $inv->update($updates);

        return [
            'success' => true,
            'message' => "Inventory #{$inv->id} ({$inv->name}) updated successfully.",
            'record' => $inv->only(['id', 'name', 'quantity', 'estimated_value', 'status', 'location']),
        ];
    }

    private function commitCreateHoliday(array $data): array
    {
        $date = (string) $data['holiday_date'];
        if (Holiday::whereDate('holiday_date', $date)->exists()) {
            throw new \RuntimeException("A holiday on {$date} already exists.");
        }

        $holiday = Holiday::create([
            'name' => trim((string) $data['name']),
            'holiday_date' => $date,
            'is_paid' => (bool) ($data['is_paid'] ?? true),
            'paid_hours' => max(0, min(24, (float) ($data['paid_hours'] ?? 8))),
            'worked_multiplier' => max(1, min(5, (float) ($data['worked_multiplier'] ?? 1.5))),
            'notes' => 'Added via AI Assistant',
        ]);

        return [
            'success' => true,
            'message' => "Holiday '{$holiday->name}' on {$holiday->holiday_date->format('M d, Y')} added.",
            'record' => ['id' => $holiday->id, 'name' => $holiday->name],
        ];
    }

    private function executeTool(string $name, array $args): array
    {
        try {
            return match ($name) {
                'get_dashboard_summary' => $this->toolDashboardSummary(),
                'search_inventory' => $this->toolSearchInventory($args),
                'search_clients' => $this->toolSearchClients($args),
                'search_orders' => $this->toolSearchOrders($args),
                'get_sales_report' => $this->toolSalesReport($args),
                'query_intake_streams' => $this->toolQueryIntakeStreams($args),
                'get_refurb_ecommerce_stats' => $this->toolRefurbEcommerceStats($args),
                'query_pallets_and_shipments' => $this->toolPalletsAndShipments($args),
                'query_invoices_and_expenses' => $this->toolInvoicesAndExpenses($args),
                'get_hr_summary' => $this->toolHrSummary(),
                'query_hr_details' => $this->toolHrDetails($args),
                'propose_create_client' => $this->stageAction('create_client', 'Create New Client', [
                    'name' => trim((string) ($args['name'] ?? '')),
                    'email' => trim((string) ($args['email'] ?? '')),
                    'phone' => trim((string) ($args['phone'] ?? '')),
                    'company' => trim((string) ($args['company'] ?? '')),
                    'address' => trim((string) ($args['address'] ?? '')),
                ]),
                'propose_update_inventory' => $this->stageUpdateInventory($args),
                'propose_create_holiday' => $this->stageAction('create_holiday', 'Add Company Holiday', [
                    'name' => trim((string) ($args['name'] ?? '')),
                    'holiday_date' => trim((string) ($args['holiday_date'] ?? '')),
                    'is_paid' => $args['is_paid'] ?? true,
                    'paid_hours' => $args['paid_hours'] ?? 8,
                    'worked_multiplier' => $args['worked_multiplier'] ?? 1.5,
                ]),
                default => ['error' => 'Unknown or disallowed tool requested.'],
            };
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private function stageUpdateInventory(array $args): array
    {
        $inv = Inventory::find((int) ($args['id'] ?? 0));
        if (! $inv) {
            return ['error' => 'Inventory item not found. Search inventory first to get the exact ID.'];
        }

        $payload = ['id' => $inv->id, 'item_name' => $inv->name];
        foreach (['estimated_value', 'quantity', 'status', 'location'] as $f) {
            if (array_key_exists($f, $args) && $args[$f] !== null && $args[$f] !== '') {
                $payload[$f] = $args[$f];
            }
        }

        return $this->stageAction('update_inventory', "Update Inventory #{$inv->id} ({$inv->name})", $payload);
    }

    private function stageAction(string $type, string $title, array $payload): array
    {
        $token = (string) Str::uuid();
        Cache::put(self::CACHE_PREFIX . $token, [
            'user_id' => Auth::id(),
            'type' => $type,
            'payload' => $payload,
        ], now()->addMinutes(10));

        return [
            'status' => 'pending_confirmation',
            'message' => 'Staged for admin confirmation. Tell the user to click "Confirm & Execute" on the preview card.',
            'pending_action' => [
                'token' => $token,
                'type' => $type,
                'title' => $title,
                'fields' => $payload,
            ],
        ];
    }

    private function toolDashboardSummary(): array
    {
        $ordersRev = Schema::hasTable('orders') ? (float) Order::whereNotIn('status', ['cancelled'])->sum('total') : 0;
        $invRev = Schema::hasTable('sales_invoices') ? (float) SalesInvoice::where('status', 'paid')->sum('total') : 0;
        $invCount = Schema::hasTable('inventories') ? Inventory::count() : 0;
        $invUnits = Schema::hasTable('inventories') ? (int) Inventory::sum('quantity') : 0;
        $invVal = Schema::hasTable('inventories')
            ? (float) Inventory::sum(DB::raw('COALESCE(estimated_value, 0) * CASE WHEN COALESCE(quantity, 0) = 0 THEN 1 ELSE quantity END'))
            : 0;

        return [
            'total_revenue_usd' => round($ordersRev + $invRev, 2),
            'inventory_items' => $invCount,
            'inventory_units' => $invUnits,
            'inventory_valuation_usd' => round($invVal, 2),
            'total_orders' => Schema::hasTable('orders') ? Order::count() : 0,
            'total_clients' => Schema::hasTable('clients') ? Client::count() : 0,
        ];
    }

    private function matchingCategoryIds(string $q): array
    {
        if ($q === '' || ! Schema::hasTable('categories')) {
            return [];
        }

        return DB::table('categories')->where('name', 'like', "%{$q}%")->pluck('id')->all();
    }

    private function toolSearchInventory(array $args): array
    {
        $q = trim((string) ($args['query'] ?? ''));
        $status = trim((string) ($args['status'] ?? ''));
        $catIds = $this->matchingCategoryIds($q);

        $builder = Inventory::query()->select(['id', 'name', 'barcode', 'brand', 'model', 'category', 'quantity', 'estimated_value', 'status']);
        if ($q !== '') {
            $builder->where(function ($sq) use ($q, $catIds) {
                $sq->where('name', 'like', "%{$q}%")
                    ->orWhere('barcode', 'like', "%{$q}%")
                    ->orWhere('brand', 'like', "%{$q}%")
                    ->orWhere('model', 'like', "%{$q}%")
                    ->orWhere('category', 'like', "%{$q}%")
                    ->orWhere('sub_category', 'like', "%{$q}%")
                    ->orWhere('sub_sub_category', 'like', "%{$q}%");
                if (! empty($catIds)) {
                    $sq->orWhereIn('category_id', $catIds)
                        ->orWhereIn('sub_category_id', $catIds)
                        ->orWhereIn('sub_sub_category_id', $catIds);
                }
            });
        }
        if ($status !== '') {
            $builder->where('status', $status);
        }

        $totalRecords = (clone $builder)->count();
        $totalQty = (int) (clone $builder)->sum(DB::raw('COALESCE(quantity, 1)'));

        return [
            'total_matching_records' => $totalRecords,
            'total_matching_quantity' => $totalQty,
            'items' => $builder->latest('id')->limit(10)->get()->toArray(),
        ];
    }

    private function toolSearchClients(array $args): array
    {
        $q = trim((string) ($args['query'] ?? ''));
        $builder = Client::query()->select(['id', 'name', 'email', 'phone', 'company']);
        if ($q !== '') {
            $builder->where(function ($sq) use ($q) {
                $sq->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('company', 'like', "%{$q}%");
            });
        }

        return ['clients' => $builder->latest('id')->limit(10)->get()->toArray()];
    }

    private function toolSearchOrders(array $args): array
    {
        $q = trim((string) ($args['query'] ?? ''));
        $builder = Order::query()->select(['id', 'order_number', 'customer_name', 'total', 'status', 'created_at']);
        if ($q !== '') {
            $builder->where(function ($sq) use ($q) {
                $sq->where('order_number', 'like', "%{$q}%")
                    ->orWhere('customer_name', 'like', "%{$q}%");
            });
        }

        return ['orders' => $builder->latest('id')->limit(10)->get()->toArray()];
    }

    private function toolSalesReport(array $args): array
    {
        $start = trim((string) ($args['start_date'] ?? '')) ?: now()->startOfMonth()->toDateString();
        $end = trim((string) ($args['end_date'] ?? '')) ?: now()->endOfMonth()->toDateString();

        $storeOrders = Order::whereNotIn('status', ['cancelled'])
            ->whereBetween(DB::raw('DATE(created_at)'), [$start, $end]);
        $storeCount = (clone $storeOrders)->count();
        $storeTotal = (float) (clone $storeOrders)->sum('total');

        $ebayCount = 0;
        $ebayTotal = 0.0;
        if (Schema::hasTable('ebay_orders')) {
            $ebay = DB::table('ebay_orders')
                ->whereRaw("UPPER(COALESCE(cancel_state, '')) NOT IN ('CANCELED', 'CANCELLED')")
                ->whereBetween(DB::raw('COALESCE(DATE(ebay_created_at), DATE(created_at))'), [$start, $end]);
            $ebayCount = (clone $ebay)->count();
            $ebayTotal = (float) (clone $ebay)->sum('total_amount');
        }

        $paidInvoicesCount = 0;
        $paidInvoicesTotal = 0.0;
        if (Schema::hasTable('sales_invoices')) {
            $invQ = SalesInvoice::where('status', 'paid')
                ->whereBetween(DB::raw('DATE(created_at)'), [$start, $end]);
            $paidInvoicesCount = (clone $invQ)->count();
            $paidInvoicesTotal = (float) (clone $invQ)->sum('total');
        }

        return [
            'start_date' => $start,
            'end_date' => $end,
            'store_orders_count' => $storeCount,
            'store_sales_usd' => round($storeTotal, 2),
            'paid_invoices_count' => $paidInvoicesCount,
            'paid_invoices_usd' => round($paidInvoicesTotal, 2),
            'ebay_orders_count' => $ebayCount,
            'ebay_sales_usd' => round($ebayTotal, 2),
            'combined_sales_usd' => round($storeTotal + $paidInvoicesTotal + $ebayTotal, 2),
        ];
    }

    private function toolQueryIntakeStreams(array $args): array
    {
        $stream = strtolower(trim((string) ($args['stream'] ?? 'all')));
        $q = trim((string) ($args['query'] ?? ''));
        $status = trim((string) ($args['status'] ?? ''));

        $map = [
            'refurbish' => ['table' => 'refurbishing_items', 'label' => 'Processing Intake (Refurbishing DB)', 'nameCol' => 'name'],
            'ecommerce' => ['table' => 'ecommerce_items', 'label' => 'E-commerce Items', 'nameCol' => 'name'],
            'it_assets' => ['table' => 'it_assets_items', 'label' => 'IT Assets Intake', 'nameCol' => 'name'],
            'data_destruction' => ['table' => 'data_destruction_items', 'label' => 'NIST / Data Destruction', 'nameCol' => 'name'],
            'universal_waste' => ['table' => 'universal_waste_items', 'label' => 'Universal Waste Intake', 'nameCol' => 'name'],
            'repair' => ['table' => 'repair_entries', 'label' => 'Repair Intake', 'nameCol' => 'device_type'],
        ];

        $targets = match ($stream) {
            'refurbish' => ['refurbish' => $map['refurbish'], 'ecommerce' => $map['ecommerce']],
            'all' => $map,
            default => isset($map[$stream]) ? [$stream => $map[$stream]] : $map,
        };
        $summary = [];
        $totalRecords = 0;
        $totalQty = 0;

        foreach ($targets as $key => $cfg) {
            $tbl = $cfg['table'];
            if (! Schema::hasTable($tbl)) {
                continue;
            }

            $qb = DB::table($tbl)->whereNull('deleted_at');
            if ($status !== '') {
                $qb->where('status', $status);
            }
            if ($q !== '') {
                $catIds = $this->matchingCategoryIds($q);
                $qb->where(function ($sq) use ($q, $key, $catIds) {
                    if ($key === 'repair') {
                        $sq->where('device_type', 'like', "%{$q}%")
                            ->orWhere('category', 'like', "%{$q}%")
                            ->orWhere('sub_category', 'like', "%{$q}%")
                            ->orWhere('brand_category', 'like', "%{$q}%")
                            ->orWhere('item_description', 'like', "%{$q}%")
                            ->orWhere('notes', 'like', "%{$q}%");
                    } else {
                        $sq->where('name', 'like', "%{$q}%")
                            ->orWhere('brand', 'like', "%{$q}%")
                            ->orWhere('model', 'like', "%{$q}%")
                            ->orWhere('category', 'like', "%{$q}%")
                            ->orWhere('sub_category', 'like', "%{$q}%")
                            ->orWhere('sub_sub_category', 'like', "%{$q}%")
                            ->orWhere('notes', 'like', "%{$q}%");
                    }
                    if (! empty($catIds)) {
                        $sq->orWhereIn('category_id', $catIds)
                            ->orWhereIn('sub_category_id', $catIds)
                            ->orWhereIn('sub_sub_category_id', $catIds);
                    }
                });
            }

            $cnt = (clone $qb)->count();
            $qty = (int) (clone $qb)->sum(DB::raw('COALESCE(quantity, 1)'));
            $samples = (clone $qb)->orderByDesc('id')->limit(5)->get([
                'id',
                DB::raw("{$cfg['nameCol']} as title"),
                'category',
                'quantity',
                'status',
            ])->toArray();

            $totalRecords += $cnt;
            $totalQty += $qty;
            $summary[$key] = [
                'label' => $cfg['label'],
                'record_count' => $cnt,
                'total_quantity' => $qty,
                'sample_items' => $samples,
            ];
        }

        return [
            'filter_stream' => $stream,
            'filter_query' => $q,
            'total_matching_records' => $totalRecords,
            'total_matching_quantity' => $totalQty,
            'streams' => $summary,
        ];
    }

    private function toolRefurbEcommerceStats(array $args): array
    {
        $ctrl = app(\App\Http\Controllers\Admin\EbayProductController::class);
        $stats = $ctrl->getSummaryStats();
        $q = strtolower(trim((string) ($args['query'] ?? '')));

        if ($q === '') {
            return [
                'source' => 'Refurb / E-commerce (EbayProductController)',
                'total_folders' => (int) ($stats['folders'] ?? 0),
                'total_images' => (int) ($stats['images'] ?? 0),
                'total_quantity' => (int) ($stats['quantity'] ?? 0),
                'marked_count' => (int) ($stats['marked'] ?? 0),
                'sold_count' => (int) ($stats['sold'] ?? 0),
            ];
        }

        // Also search folder metadata when a keyword like "laptop" is requested
        $basePath = storage_path('app/public/ebay_products');
        if (! is_dir($basePath)) {
            $basePath = public_path('storage/ebay_products');
        }
        $matchedFolders = 0;
        $matchedImages = 0;
        $matchedQty = 0;
        $samples = [];

        if (is_dir($basePath)) {
            foreach (\Illuminate\Support\Facades\File::directories($basePath) as $dir) {
                $metaFile = $dir . DIRECTORY_SEPARATOR . 'metadata.json';
                if (! is_file($metaFile)) {
                    continue;
                }
                $meta = json_decode((string) file_get_contents($metaFile), true);
                if (! is_array($meta)) {
                    continue;
                }
                $haystack = strtolower(implode(' ', [
                    $meta['folder_name'] ?? '',
                    $meta['product_name'] ?? '',
                    $meta['notes'] ?? '',
                    $meta['condition'] ?? '',
                    $meta['grade'] ?? '',
                    basename($dir),
                ]));
                if (str_contains($haystack, $q)) {
                    $matchedFolders++;
                    $matchedImages += count($meta['images'] ?? []);
                    $qty = (int) ($meta['quantity'] ?? 1);
                    $matchedQty += $qty;
                    if (count($samples) < 5) {
                        $samples[] = [
                            'folder' => basename($dir),
                            'name' => $meta['folder_name'] ?? ($meta['product_name'] ?? basename($dir)),
                            'quantity' => $qty,
                            'images' => count($meta['images'] ?? []),
                        ];
                    }
                }
            }
        }

        return [
            'source' => 'Refurb / E-commerce Folders',
            'overall_stats' => $stats,
            'filter_query' => $q,
            'matching_folders' => $matchedFolders,
            'matching_images' => $matchedImages,
            'matching_quantity' => $matchedQty,
            'sample_folders' => $samples,
        ];
    }

    private function toolHrSummary(): array
    {
        $activeEmp = Schema::hasTable('employees') ? DB::table('employees')->whereNull('deleted_at')->where('is_resigned', 0)->count() : 0;
        $squareLinked = Schema::hasTable('employees') ? DB::table('employees')->whereNull('deleted_at')->whereNotNull('square_team_member_id')->count() : 0;
        $today = now(config('hr.timezone', 'America/Denver'))->toDateString();
        $presentToday = Schema::hasTable('attendances') ? DB::table('attendances')->where('attendance_date', $today)->count() : 0;
        $upcomingHolidays = Schema::hasTable('holidays')
            ? DB::table('holidays')->where('holiday_date', '>=', $today)->orderBy('holiday_date')->limit(5)->get(['name', 'holiday_date', 'is_paid'])->toArray()
            : [];

        return [
            'active_employees' => $activeEmp,
            'square_linked_employees' => $squareLinked,
            'attendance_records_today' => $presentToday,
            'upcoming_holidays' => $upcomingHolidays,
        ];
    }

    private function toolPalletsAndShipments(array $args): array
    {
        $q = trim((string) ($args['query'] ?? ''));
        $status = trim((string) ($args['status'] ?? ''));

        $palletsCount = 0;
        $palletsEstCount = 0;
        $palletsWeight = 0.0;
        $palletSamples = [];

        if (Schema::hasTable('pallets')) {
            $pq = DB::table('pallets')->whereNull('deleted_at');
            if ($status !== '') {
                $pq->where('status', $status);
            }
            if ($q !== '') {
                $pq->where(function ($sq) use ($q) {
                    $sq->where('barcode_number', 'like', "%{$q}%")
                        ->orWhere('description', 'like', "%{$q}%")
                        ->orWhere('job_no', 'like', "%{$q}%")
                        ->orWhere('put_away_location', 'like', "%{$q}%");
                });
            }
            $palletsCount = (clone $pq)->count();
            $palletsEstCount = (int) (clone $pq)->sum(DB::raw('COALESCE(estimated_count, 0)'));
            $palletsWeight = round((float) (clone $pq)->sum(DB::raw('COALESCE(net_weight, 0)')), 2);
            $palletSamples = (clone $pq)->orderByDesc('id')->limit(5)->get(['id', 'barcode_number', 'status', 'estimated_count', 'net_weight', 'put_away_location'])->toArray();
        }

        $shipmentsCount = 0;
        $shipmentsWeight = 0.0;
        $shipmentSamples = [];
        if (Schema::hasTable('shipment_intakes')) {
            $sq = DB::table('shipment_intakes')->whereNull('deleted_at');
            if ($status !== '') {
                $sq->where('status', $status);
            }
            if ($q !== '') {
                $sq->where(function ($w) use ($q) {
                    $w->where('barcode_number', 'like', "%{$q}%")
                        ->orWhere('pallet_number', 'like', "%{$q}%")
                        ->orWhere('description', 'like', "%{$q}%")
                        ->orWhere('job_no', 'like', "%{$q}%");
                });
            }
            $shipmentsCount = (clone $sq)->count();
            $shipmentsWeight = round((float) (clone $sq)->sum(DB::raw('COALESCE(net_weight, 0)')), 2);
            $shipmentSamples = (clone $sq)->orderByDesc('id')->limit(5)->get(['id', 'barcode_number', 'pallet_number', 'status', 'estimated_count', 'net_weight'])->toArray();
        }

        return [
            'pallets_count' => $palletsCount,
            'pallets_estimated_items' => $palletsEstCount,
            'pallets_net_weight_lbs' => $palletsWeight,
            'sample_pallets' => $palletSamples,
            'shipments_count' => $shipmentsCount,
            'shipments_net_weight_lbs' => $shipmentsWeight,
            'sample_shipments' => $shipmentSamples,
        ];
    }

    private function toolInvoicesAndExpenses(array $args): array
    {
        $start = trim((string) ($args['start_date'] ?? ''));
        $end = trim((string) ($args['end_date'] ?? ''));

        $invPaidCount = 0;
        $invPaidTotal = 0.0;
        $invPendingCount = 0;
        $invPendingTotal = 0.0;

        if (Schema::hasTable('sales_invoices')) {
            $baseInv = DB::table('sales_invoices')->whereNull('deleted_at');
            if ($start !== '' && $end !== '') {
                $baseInv->whereBetween(DB::raw('DATE(created_at)'), [$start, $end]);
            }
            $invPaidCount = (clone $baseInv)->where('status', 'paid')->count();
            $invPaidTotal = round((float) (clone $baseInv)->where('status', 'paid')->sum('total'), 2);
            $invPendingCount = (clone $baseInv)->whereIn('status', ['pending', 'unpaid', 'draft'])->count();
            $invPendingTotal = round((float) (clone $baseInv)->whereIn('status', ['pending', 'unpaid', 'draft'])->sum('total'), 2);
        }

        $expCount = 0;
        $expTotal = 0.0;
        $expByCat = [];
        if (Schema::hasTable('expenses')) {
            $baseExp = DB::table('expenses')->whereNull('deleted_at');
            if ($start !== '' && $end !== '') {
                $baseExp->whereBetween('date', [$start, $end]);
            }
            $expCount = (clone $baseExp)->count();
            $expTotal = round((float) (clone $baseExp)->sum('amount'), 2);
            $expByCat = (clone $baseExp)->select('category', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total'))
                ->groupBy('category')->orderByDesc('total')->limit(5)->get()->toArray();
        }

        return [
            'paid_invoices_count' => $invPaidCount,
            'paid_invoices_usd' => $invPaidTotal,
            'pending_invoices_count' => $invPendingCount,
            'pending_invoices_usd' => $invPendingTotal,
            'expenses_count' => $expCount,
            'expenses_total_usd' => $expTotal,
            'expenses_by_category' => $expByCat,
        ];
    }

    private function toolHrDetails(array $args): array
    {
        $q = trim((string) ($args['query'] ?? ''));
        $payMonth = trim((string) ($args['pay_month'] ?? ''));

        $empList = [];
        if (Schema::hasTable('employees')) {
            $eq = DB::table('employees')->whereNull('deleted_at')->where('is_resigned', 0);
            if ($q !== '') {
                $eq->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('employee_id', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            }
            $empList = $eq->orderBy('name')->limit(10)->get(['id', 'employee_id', 'name', 'email', 'square_team_member_id'])->toArray();
        }

        $payrollCount = 0;
        $payrollNetTotal = 0.0;
        if (Schema::hasTable('payrolls')) {
            $pq = DB::table('payrolls')->whereNull('deleted_at');
            if ($payMonth !== '') {
                $pq->where('pay_month', $payMonth);
            }
            $payrollCount = (clone $pq)->count();
            $payrollNetTotal = round((float) (clone $pq)->sum('net_salary'), 2);
        }

        return [
            'matching_employees' => $empList,
            'payrolls_count' => $payrollCount,
            'payrolls_net_total_usd' => $payrollNetTotal,
        ];
    }

    private function callGemini(string $apiKey, string $model, array $payload): array
    {
        $http = Http::timeout(30)->acceptJson();

        if (! ini_get('curl.cainfo') && ! ini_get('openssl.cafile')) {
            $localCa = 'C:/wamp64/apps/phpmyadmin5.2.3/vendor/composer/ca-bundle/res/cacert.pem';
            if (file_exists($localCa)) {
                $http = $http->withOptions(['verify' => $localCa]);
            }
        }

        $candidates = array_values(array_unique([$model, 'gemini-2.5-flash-lite', 'gemini-3-flash-preview']));
        $lastErr = 'Gemini API request failed.';

        foreach ($candidates as $idx => $candidateModel) {
            if ($idx > 0) {
                usleep(350000);
            }
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$candidateModel}:generateContent?key={$apiKey}";
            $res = $http->post($url, $payload);

            if ($res->successful()) {
                return $res->json() ?? [];
            }

            $status = $res->status();
            $lastErr = $res->json('error.message') ?? ("HTTP {$status}");
            if (! in_array($status, [404, 429, 500, 503], true) && ! str_contains(strtolower($lastErr), 'high demand')) {
                break;
            }
        }

        throw new \RuntimeException('Gemini API error: ' . $lastErr);
    }

    private function toolDeclarations(): array
    {
        return [
            [
                'name' => 'get_dashboard_summary',
                'description' => 'Get overall ERP KPIs: total revenue, inventory items/units/valuation, total orders, total clients.',
                'parameters' => ['type' => 'OBJECT', 'properties' => new \stdClass()],
            ],
            [
                'name' => 'search_inventory',
                'description' => 'Search inventory items by keyword, barcode, brand, model, or status.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => ['type' => 'STRING', 'description' => 'Search keyword or barcode'],
                        'status' => ['type' => 'STRING', 'description' => 'Optional status filter e.g. In Stock, Out of Stock, LIVE ONLINE'],
                    ],
                ],
            ],
            [
                'name' => 'search_clients',
                'description' => 'Search registered clients/vendors by name, email, phone, or company.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => ['type' => 'STRING', 'description' => 'Search keyword'],
                    ],
                ],
            ],
            [
                'name' => 'search_orders',
                'description' => 'Search store orders by order number or customer name.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => ['type' => 'STRING', 'description' => 'Order number or customer name'],
                    ],
                ],
            ],
            [
                'name' => 'get_sales_report',
                'description' => 'Get combined Store + eBay sales totals for a date range (defaults to current month).',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'start_date' => ['type' => 'STRING', 'description' => 'YYYY-MM-DD'],
                        'end_date' => ['type' => 'STRING', 'description' => 'YYYY-MM-DD'],
                    ],
                ],
            ],
            [
                'name' => 'query_intake_streams',
                'description' => 'Count and search items in Refurbish, E-commerce, IT Assets, NIST/Data Destruction, Universal Waste, or Repair intake streams (e.g. count laptops in refurbish).',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'stream' => ['type' => 'STRING', 'description' => 'One of: all, refurbish, ecommerce, it_assets, data_destruction, universal_waste, repair'],
                        'query' => ['type' => 'STRING', 'description' => 'Keyword to match item name, category, brand, model (e.g. laptop, dell, desktop)'],
                        'status' => ['type' => 'STRING', 'description' => 'Optional status filter'],
                    ],
                ],
            ],
            [
                'name' => 'get_refurb_ecommerce_stats',
                'description' => 'Get exact Total Folders, Total Images, Total Quantity, Marked, and Sold counts (and optional keyword search) from the Refurb / E-commerce module.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => ['type' => 'STRING', 'description' => 'Optional keyword to filter Refurb / E-commerce folders e.g. laptop'],
                    ],
                ],
            ],
            [
                'name' => 'get_hr_summary',
                'description' => 'Get HR summary: active employees, Square-linked count, today attendance count, and upcoming holidays.',
                'parameters' => ['type' => 'OBJECT', 'properties' => new \stdClass()],
            ],
            [
                'name' => 'query_pallets_and_shipments',
                'description' => 'Count and search Receiving Intake Pallets and Shipment Intakes by barcode, description, job_no, or status.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => ['type' => 'STRING', 'description' => 'Search keyword or barcode'],
                        'status' => ['type' => 'STRING', 'description' => 'Optional status filter'],
                    ],
                ],
            ],
            [
                'name' => 'query_invoices_and_expenses',
                'description' => 'Get paid/pending Sales Invoices totals and Expenses totals (with optional date range).',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'start_date' => ['type' => 'STRING', 'description' => 'YYYY-MM-DD'],
                        'end_date' => ['type' => 'STRING', 'description' => 'YYYY-MM-DD'],
                    ],
                ],
            ],
            [
                'name' => 'query_hr_details',
                'description' => 'Search Employees (name, ID, email, Square link) and get Payroll totals.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => ['type' => 'STRING', 'description' => 'Employee name, ID, or email'],
                        'pay_month' => ['type' => 'STRING', 'description' => 'Optional YYYY-MM pay month'],
                    ],
                ],
            ],
            [
                'name' => 'propose_create_client',
                'description' => 'Propose creating a new client/vendor (requires admin confirmation click before saving).',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'name' => ['type' => 'STRING', 'description' => 'Full name of client'],
                        'email' => ['type' => 'STRING', 'description' => 'Unique email address'],
                        'phone' => ['type' => 'STRING', 'description' => 'Unique phone number'],
                        'company' => ['type' => 'STRING', 'description' => 'Company name'],
                        'address' => ['type' => 'STRING', 'description' => 'Street address'],
                    ],
                    'required' => ['name'],
                ],
            ],
            [
                'name' => 'propose_update_inventory',
                'description' => 'Propose updating an inventory item price, quantity, status, or location (requires admin confirmation).',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'id' => ['type' => 'INTEGER', 'description' => 'Inventory ID'],
                        'estimated_value' => ['type' => 'NUMBER', 'description' => 'New unit price / value in USD'],
                        'quantity' => ['type' => 'INTEGER', 'description' => 'New stock quantity'],
                        'status' => ['type' => 'STRING', 'description' => 'New status'],
                        'location' => ['type' => 'STRING', 'description' => 'New warehouse location'],
                    ],
                    'required' => ['id'],
                ],
            ],
            [
                'name' => 'propose_create_holiday',
                'description' => 'Propose adding a company holiday (requires admin confirmation).',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'name' => ['type' => 'STRING', 'description' => 'Holiday name'],
                        'holiday_date' => ['type' => 'STRING', 'description' => 'YYYY-MM-DD'],
                        'is_paid' => ['type' => 'BOOLEAN', 'description' => 'Whether paid holiday'],
                        'paid_hours' => ['type' => 'NUMBER', 'description' => 'Paid hours when off (default 8)'],
                        'worked_multiplier' => ['type' => 'NUMBER', 'description' => 'Rate multiplier if worked (default 1.5)'],
                    ],
                    'required' => ['name', 'holiday_date'],
                ],
            ],
        ];
    }
}
