<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pallet;
use App\Models\EcommerceItem;
use App\Models\RefurbishingItem;
use App\Models\UniversalWasteItem;
use App\Models\ConsignmentItem;
use App\Models\DataDestructionItem;
use App\Models\ItAssetsItem;
use App\Models\RepairEntry;
use App\Models\Client;
use App\Models\Employee;
use App\Models\User;
use App\Store\Models\Category;
use App\Mail\RepairDetailsNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Picqer\Barcode\BarcodeGeneratorPNG;

class ItemIntakeController extends Controller
{
    public function index(Request $request)
    {
        $typeParam = strtolower(trim((string) ($request->query('type') ?? $request->query('intake_type') ?? '')));
        if ($typeParam !== '') {
            if (str_contains($typeParam, 'consign')) {
                return redirect()->route('admin.items-lot.intake.consignment');
            }
            if (str_contains($typeParam, 'repair')) {
                return redirect()->route('admin.items-lot.intake.repair');
            }
            if (str_contains($typeParam, 'nist') || str_contains($typeParam, 'destruction') || $typeParam === 'dd') {
                return redirect()->route('admin.items-lot.intake.nist');
            }
            if (str_contains($typeParam, 'it') || str_contains($typeParam, 'asset')) {
                return redirect()->route('admin.items-lot.intake.it-assets');
            }
            if (str_contains($typeParam, 'universal') || str_contains($typeParam, 'waste') || $typeParam === 'uw') {
                return redirect()->route('admin.items-lot.intake.universal-waste');
            }
            return redirect()->route('admin.items-lot.intake.refurb');
        }

        return view('admin.intake.select-type');
    }

    public function refurb()
    {
        return $this->renderIntakePage('eBay Product Intake', [
            'ddEntries' => true,
            'itEntries' => true,
            'categories' => true,
            'clients' => false,
        ]);
    }

    public function nist()
    {
        return $this->renderIntakePage('Data Destruction Intake', [
            'ddEntries' => false,
            'itEntries' => false,
            'categories' => true,
            'clients' => false,
        ]);
    }

    public function itAssets()
    {
        return $this->renderIntakePage('IT Assets Intake', [
            'ddEntries' => false,
            'itEntries' => false,
            'categories' => true,
            'clients' => false,
        ]);
    }

    public function consignment()
    {
        return $this->renderIntakePage('Consignment Intake', [
            'ddEntries' => false,
            'itEntries' => false,
            'categories' => true,
            'clients' => false,
        ]);
    }

    public function repair()
    {
        return $this->renderIntakePage('Repair Intake', [
            'ddEntries' => false,
            'itEntries' => false,
            'categories' => false,
            'clients' => true,
        ]);
    }

    public function universalWaste()
    {
        return $this->renderIntakePage('Universal Waste Intake', [
            'ddEntries' => false,
            'itEntries' => false,
            'categories' => true,
            'clients' => false,
        ]);
    }

    private function renderIntakePage(string $activeType, array $needs)
    {
        $pallets_list = Pallet::select(['id', 'barcode_number', 'client_id', 'put_away_location'])
            ->with('client:id,name,company')
            ->latest()
            ->get();

        $ddEntries = !empty($needs['ddEntries'])
            ? DataDestructionItem::select([
                'id', 'pallet_id', 'pallet_number', 'name', 'brand', 'model',
                'serial_number', 'category_id', 'category', 'condition',
                'estimated_value', 'weight', 'quantity', 'notes',
            ])->with([
                'pallet' => fn ($q) => $q->select(['id', 'barcode_number', 'client_id', 'put_away_location']),
                'pallet.client:id,name,company',
            ])->latest()->get()
            : collect();

        $itEntries = !empty($needs['itEntries'])
            ? ItAssetsItem::select([
                'id', 'pallet_id', 'pallet_number', 'name', 'brand', 'model',
                'serial_number', 'category_id', 'category', 'condition',
                'estimated_value', 'weight', 'quantity', 'notes',
            ])->with([
                'pallet' => fn ($q) => $q->select(['id', 'barcode_number', 'client_id', 'put_away_location']),
                'pallet.client:id,name,company',
            ])->latest()->get()
            : collect();

        $categories = !empty($needs['categories'])
            ? Category::select(['id', 'name'])->whereNull('parent_id')->orderBy('name')->get()
            : collect();

        $employees = Employee::select(['id', 'name'])->where('is_resigned', 0)->orderBy('name')->get();
        if ($employees->isEmpty()) {
            $employees = User::select(['id', 'name'])->orderBy('name')->get();
        }

        $clients = !empty($needs['clients'])
            ? Client::select(['id', 'name', 'company', 'email', 'phone'])->orderBy('name')->get()
            : collect();

        $marketingRefs = ['No reference', 'Facebook', 'Google', 'Referral', 'Trade Show'];

        return view('admin.intake.item-intake', [
            'activeType' => $activeType,
            'pallets_list' => $pallets_list,
            'ddEntries' => $ddEntries,
            'itEntries' => $itEntries,
            'categories' => $categories,
            'employees' => $employees,
            'clients' => $clients,
            'marketingRefs' => $marketingRefs,
        ]);
    }

    /**
     * Generate barcode
     */
    public function generateBarcode(Request $request)
    {
        // Accept both 'type' (prefix: EC, RF, UW) and 'intake_type' (full name)
        $type = $request->input('type');
        $intakeType = $request->input('intake_type');

        // Determine prefix
        if ($type) {
            // If type is provided (prefix), use it directly
            $prefix = strtoupper($type);
        } else {
            // If intake_type is provided (full name), convert to prefix
            $prefix = match ($intakeType) {
                'Refurbishing Intake', 'Refurbishing', 'eBay Product Intake', 'eBay Product', 'Refurbished Intake', 'Refurbished/ECommerce intake', 'Refurbished/ECommerce Intake', 'Refurb/E-commerce Intake', 'Refurb/E-Commerce Intake' => 'EB',
                'Universal Waste Intake' => 'UW',
                'Data Destruction Intake' => 'DD',
                'Consignment Intake', 'Consignment' => 'CN',
                'IT Assets Intake', 'IT Assets' => 'IT',
                'Repair Intake', 'Repair' => 'PAL',
                default => 'EB',
            };
        }

        if ($prefix === 'PAL') {
            $barcode = 'PAL-' . mt_rand(1000000000, 9999999999);
        } else {
            $barcode = $prefix . str_pad(mt_rand(1, 999999999), 10, '0', STR_PAD_LEFT);
        }

        try {
            $generator = new BarcodeGeneratorPNG();
            $barcodeImage = $generator->getBarcode($barcode, $generator::TYPE_CODE_128, 2, 40);
            $barcodeBase64 = base64_encode($barcodeImage);

            return response()->json([
                'success' => true,
                'barcode' => $barcode,
                'barcode_image' => '<img src="data:image/png;base64,' . $barcodeBase64 . '" alt="' . $barcode . '" style="max-width: 300px; height: auto;">',
                'barcodeBase64' => $barcodeBase64,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate barcode: ' . $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Generate a new 6-digit numeric job number (AJAX)
     */
    public function getJobNumber()
    {
        try {
            do {
                $jobNo = (string) mt_rand(100000, 999999);
            } while (Pallet::where('job_no', $jobNo)->exists());

            return response()->json([
                'success' => true,
                'job_no' => $jobNo
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Create a new client (AJAX)
     */
    public function createClient(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|min:2',
                'email' => 'nullable|email',
                'phone' => 'nullable|string',
                'company' => 'nullable|string',
                'address' => 'nullable|string',
            ]);

            $client = Client::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Client created successfully',
                'client' => $client
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * Generate barcode from existing pallet
     */
    public function generateExistingBarcode(Request $request)
    {
        $barcode = $request->input('barcode') ?? $request->input('pallet_id');

        if (!$barcode) {
            return response()->json([
                'success' => false,
                'message' => 'Barcode or pallet_id is required',
            ], 400);
        }

        try {
            $generator = new BarcodeGeneratorPNG();
            $barcodeImage = $generator->getBarcode($barcode, $generator::TYPE_CODE_128);
            $barcodeBase64 = base64_encode($barcodeImage);

            return response()->json([
                'success' => true,
                'barcode' => $barcode,
                'barcode_image' => '<img src="data:image/png;base64,' . $barcodeBase64 . '" alt="' . $barcode . '" style="max-width: 300px; height: auto;">',
                'barcodeBase64' => $barcodeBase64,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate barcode: ' . $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get all categories for dropdown
     */
    public function getCategories()
    {
        try {
            $categories = Category::whereNull('parent_id')->orderBy('name')->get();
            return response()->json([
                'success' => true,
                'categories' => $categories,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch categories: ' . $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get sub-categories by parent category ID
     */
    public function getSubCategories(Request $request)
    {
        try {
            $parentId = $request->input('parent_id');
            
            if (!$parentId) {
                return response()->json([
                    'success' => true,
                    'categories' => [],
                ]);
            }

            if (!is_numeric($parentId)) {
                $parent = Category::where('name', $parentId)->first();
                $parentId = $parent ? $parent->id : null;
            }

            if (!$parentId) {
                return response()->json([
                    'success' => true,
                    'categories' => [],
                ]);
            }
            
            $subCategories = Category::where('parent_id', $parentId)->orderBy('name')->get();
            return response()->json([
                'success' => true,
                'categories' => $subCategories,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch sub-categories: ' . $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Save repair intake entry (supports multiple items, pallet, technician section, draft status & email)
     */
    protected function saveRepairIntake(Request $request)
    {
        \Log::info('ItemIntake: Saving Repair Intake', $request->all());

        if ($request->has('repair_items') && is_string($request->repair_items)) {
            $decoded = json_decode($request->repair_items, true);
            if (is_array($decoded)) {
                $request->merge(['repair_items' => $decoded]);
            }
        }

        $validationRules = [
            'barcode' => 'required|string',
            'client_id' => 'required|integer|exists:clients,id',
            'intake_date' => 'nullable|date',
            'job_no' => 'nullable|string|max:100',
            'put_away_location' => 'required|string|max:255',
            'marketing_reference' => 'nullable|string|max:255',
            'receiving_employee' => 'nullable|string|max:255',
            'receiving_notes' => 'nullable|string',
            'technician' => 'nullable|string|max:255',
            'technician_notes' => 'nullable|string',
            'repair_status' => 'nullable|string|max:100',
            'is_draft' => 'nullable',
            'send_email' => 'nullable',
            'repair_items' => 'nullable|array',
            'repair_items.*.name' => 'nullable|string|max:255',
            'repair_items.*.brand' => 'nullable|string|max:255',
            'repair_items.*.model' => 'nullable|string|max:255',
            'repair_items.*.serial' => 'nullable|string|max:255',
            'repair_items.*.previous_asset_tag' => 'nullable|string|max:255',
            'repair_items.*.manufacture_serial' => 'nullable|string|max:255',
            'photos.*' => 'nullable|file|max:524288',
        ];

        try {
            $validated = $request->validate($validationRules);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('ItemIntake Repair: Validation failed', ['errors' => $e->errors()]);
            $msg = 'Validation error: ' . implode(', ', \Illuminate\Support\Arr::flatten($e->errors()));
            if (str_contains($msg, 'failed to upload')) {
                $msg .= ' (File exceeds PHP upload_max_filesize=' . ini_get('upload_max_filesize') . ' / post_max_size=' . ini_get('post_max_size') . ')';
            }
            return response()->json([
                'success' => false,
                'message' => $msg,
                'errors' => $e->errors(),
            ], 422);
        }

        try {
            $storedPhotoPaths = [];
            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $photo) {
                    if ($photo->isValid()) {
                        $storedPhotoPaths[] = \App\Support\ThumbnailHelper::storeUploadedPhoto($photo, 'repairentry', 'rep');
                    }
                }
            }

            $client = Client::findOrFail($validated['client_id']);
            $palletBarcode = $validated['barcode'];
            $isDraft = $request->boolean('is_draft') || strcasecmp((string)$request->input('status'), 'draft') === 0;
            $intakeDate = !empty($validated['intake_date'])
                ? \Carbon\Carbon::parse($validated['intake_date'])->setTimeFrom(now())
                : now();

            $pallet = Pallet::firstOrNew(['barcode_number' => $palletBarcode]);
            $itemsInput = $request->input('repair_items', []);
            if (empty($itemsInput)) {
                $itemsInput = [[
                    'name' => $request->input('item_name') ?: 'Repair Item',
                    'brand' => $request->input('brand') ?: '',
                    'model' => $request->input('model') ?: '',
                    'serial' => $request->input('serial_number') ?: '',
                ]];
            }

            if (!$pallet->exists) {
                $pallet->client_id = $client->id;
                if (\Illuminate\Support\Facades\Schema::hasColumn('pallets', 'date')) {
                    $pallet->date = $intakeDate;
                } else {
                    $pallet->created_at = $intakeDate;
                }
                $pallet->description = 'Repair Intake Pallet';
                $pallet->put_away_location = $validated['put_away_location'];
                $pallet->marketing_reference = $validated['marketing_reference'] ?? 'No reference';
                $pallet->receiving_employee = $validated['receiving_employee'] ?? null;
                $pallet->job_no = $validated['job_no'] ?? null;
                $pallet->notes = $validated['receiving_notes'] ?? null;
                $pallet->status = $isDraft ? 'Draft' : 'Received';
                $pallet->gross_weight = 0;
                $pallet->tare_weight = 0;
                $pallet->net_weight = 0;
                $pallet->estimated_count = count($itemsInput);
                if (!empty($storedPhotoPaths)) {
                    $pallet->photos_paths = $storedPhotoPaths;
                }
                $pallet->save();
            } elseif (!$isDraft && in_array($pallet->status, ['Received', 'pending', ''], true)) {
                $pallet->status = 'Processing';
                $pallet->save();
            }

            $status = $isDraft ? RepairEntry::STATUS_DRAFT : ($validated['repair_status'] ?? RepairEntry::STATUS_RECEIVING);
            $technician = !empty($validated['technician']) ? trim($validated['technician']) : null;
            $receivingNotes = $validated['receiving_notes'] ?? '';
            $techNotes = $validated['technician_notes'] ?? '';
            $combinedNotes = trim(($receivingNotes ? "Receiving Notes: $receivingNotes\n" : "") . ($techNotes ? "Tech Notes: $techNotes" : ""));

            // Prepare structured item details with individual barcodes
            $structuredItems = [];
            $names = [];
            $brands = [];
            $serials = [];
            $descriptions = [];

            foreach ($itemsInput as $idx => $item) {
                $devName = trim($item['name'] ?? 'Repair Item') ?: 'Repair Item';
                $brand = trim($item['brand'] ?? '');
                $model = trim($item['model'] ?? '');
                $serial = trim($item['serial'] ?? '');
                $previousAssetTag = trim($item['previous_asset_tag'] ?? '');
                $manufactureSerial = trim($item['manufacture_serial'] ?? '');
                $barcode = 'REP-' . mt_rand(1000000000, 9999999999);
                $desc = trim($devName . ($brand ? ' - ' . $brand : '') . ($model ? ' ' . $model : ''));

                $structuredItems[] = [
                    'name' => $devName,
                    'brand' => $brand,
                    'model' => $model,
                    'serial' => $serial,
                    'previousAssetTag' => $previousAssetTag,
                    'manufactureSerial' => $manufactureSerial,
                    'barcode' => $barcode,
                ];

                $names[] = $devName;
                if ($brand) $brands[] = $brand;
                if ($serial) $serials[] = $serial;
                if ($desc) $descriptions[] = $desc;
            }

            $primaryDeviceType = implode(', ', $names);
            $primaryBrand = implode(', ', array_unique($brands));
            $primarySerial = implode(', ', $serials);
            $primaryDescription = implode('; ', $descriptions);
            // Truncate description to fit in VARCHAR(255) column
            if (strlen($primaryDescription) > 255) {
                $primaryDescription = substr($primaryDescription, 0, 252) . '...';
            }
            $primaryBarcode = $structuredItems[0]['barcode'];
            $itemsCount = count($structuredItems);

            // Extract first item's asset tag and serial for direct column storage
            $firstPreviousAssetTag = $structuredItems[0]['previousAssetTag'] ?? null;
            $firstManufactureSerial = $structuredItems[0]['manufactureSerial'] ?? null;

            $repair = RepairEntry::create([
                'user_id' => $client->id,
                'customer_name' => $client->name,
                'customer_email' => $client->email,
                'customer_phone' => $client->phone,
                'device_type' => $primaryDeviceType ?: 'Repair Item',
                'brand_category' => $primaryBrand ?: null,
                'item_description' => $primaryDescription ?: ($primaryDeviceType ?: 'Repair Item'),
                'serial_number' => $primarySerial ?: null,
                'previous_asset_tag_sn' => $firstPreviousAssetTag,
                'manufacture_serial_number' => $firstManufactureSerial,
                'technician' => $technician,
                'status' => $status,
                'repair_status' => $status,
                'pallet_info' => $palletBarcode,
                'lot_info' => trim("Job: " . ($validated['job_no'] ?? 'N/A') . " | Ref: " . ($validated['marketing_reference'] ?? 'N/A')),
                'put_away_location' => $validated['put_away_location'],
                'notes' => $combinedNotes ?: null,
                'photos' => !empty($storedPhotoPaths) ? json_encode($storedPhotoPaths) : null,
                'quantity' => $itemsCount,
                'price' => 0,
                'item_barcode' => $primaryBarcode,
                'device_specs' => json_encode($structuredItems),
            ]);

            $createdRepairs = collect([$repair]);

            $emailSent = false;
            $sendEmail = $request->boolean('send_email');
            $recipientEmail = !empty($client->email) ? $client->email : $request->input('customer_email');
            if ($sendEmail && !empty($recipientEmail)) {
                $emailSent = true;
                dispatch(function () use ($recipientEmail, $createdRepairs, $pallet) {
                    try {
                        Mail::to($recipientEmail)->send(new RepairDetailsNotification($createdRepairs, $pallet));
                        Log::info('ItemIntake Repair: Sent repair details email to ' . $recipientEmail);
                    } catch (\Throwable $e) {
                        Log::warning('Failed to send repair intake email', ['error' => $e->getMessage()]);
                    }
                })->afterResponse();
            }

            $barcodeBase64 = '';
            try {
                $generator = new BarcodeGeneratorPNG();
                $barcodeBase64 = base64_encode(
                    $generator->getBarcode($palletBarcode, $generator::TYPE_CODE_128, 2, 40)
                );
            } catch (\Exception $e) {}

            $msg = $isDraft 
                ? 'Repair entry saved as draft successfully!' . ($emailSent ? ' Details email sent to ' . $recipientEmail . '.' : '')
                : $createdRepairs->count() . ' Repair Item(s) Saved Successfully!' . ($emailSent ? ' Confirmation email sent to ' . $recipientEmail . '.' : '');

            \Illuminate\Support\Facades\Cache::forget('processing_intake_stats');

            session()->flash('success', $msg);

            return response()->json([
                'success' => true,
                'message' => $msg,
                'barcode' => $palletBarcode,
                'barcodeBase64' => $barcodeBase64,
                'redirect_url' => route('admin.repair-intake.index'),
                'items' => $createdRepairs,
                'is_repair' => true,
            ]);
        } catch (\Exception $e) {
            \Log::error('ItemIntake Repair: Save failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to save repair entry: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Save Universal Waste Items - creates individual database records for each item
     */
    private function saveUniversalWasteItems(Request $request, $uwItemsJson)
    {
        try {
            $uwItems = json_decode($uwItemsJson, true);
            
            if (!is_array($uwItems) || count($uwItems) === 0) {
                throw new \Exception('No universal waste items provided');
            }

            \Log::info('ItemIntake UW: Processing ' . count($uwItems) . ' items');

            $createdItems = [];
            $selectedPalletId = $request->input('selected_pallet_id');
            $selectedPalletNumber = null;

            DB::transaction(function () use (
                $request,
                $uwItems,
                $selectedPalletId,
                &$selectedPalletNumber,
                &$createdItems
            ) {
                // Get pallet info if provided
                if ($selectedPalletId) {
                    $pallet = Pallet::lockForUpdate()->find($selectedPalletId);
                    if ($pallet) {
                        $selectedPalletNumber = $pallet->barcode_number;
                        
                        // Update pallet employee fields
                        if ($request->filled('universal_waste_employee')) {
                            $pallet->universal_waste_employee = $request->universal_waste_employee;
                        }
                        if ($request->filled('intake_employee')) {
                            $pallet->intake_employee = $request->intake_employee;
                        }
                        $pallet->save();
                    }
                }

                $intakeEmployeeVal = $request->universal_waste_employee 
                    ?? $request->intake_employee 
                    ?? null;
                $isDraft = $request->boolean('is_draft') || strcasecmp((string) $request->input('status'), 'draft') === 0;

                // Create each universal waste item as individual record
                foreach ($uwItems as $index => $uwItem) {
                    $itemData = [
                        'intake_type' => $request->intake_type,
                        'barcode' => $request->barcode . '-' . ($index + 1), // Add index to barcode for uniqueness
                        'name' => $uwItem['name'] ?? 'Universal Waste Item',
                        'brand' => $uwItem['brand'] ?? null,
                        'model' => $uwItem['model'] ?? null,
                        'description' => $uwItem['description'] ?? null,
                        'serial_number' => $uwItem['serial'] ?? null,
                        'previous_asset_tag' => $uwItem['previousAssetTag'] ?? null,
                        'manufacture_serial' => $uwItem['manufactureSerial'] ?? null,
                        'itir_serial' => $uwItem['serial'] ?? null,
                        'estimated_item_count' => (int) ($uwItem['estimatedItemCount'] ?? 0),
                        'gross_weight' => (float) ($uwItem['grossWeight'] ?? 0),
                        'tare_weight' => (float) ($uwItem['tareWeight'] ?? 0),
                        'weight' => (float) ($uwItem['netWeight'] ?? 0),
                        'quantity' => (int) ($uwItem['estimatedItemCount'] ?? 0),
                        'category' => $uwItem['category'] ?? $request->category ?? 'Universal Waste',
                        'sub_category' => $uwItem['subCategory'] ?? null,
                        'sub_sub_category' => $uwItem['subSubCategory'] ?? null,
                        'condition' => $request->condition ?? 'Used',
                        'estimated_value' => 0,
                        'pallet_number' => $selectedPalletNumber,
                        'pallet_id' => $selectedPalletId,
                        'item_placement' => $uwItem['putAwayLocation'] ?? $request->put_away_location ?? null,
                        'notes' => $uwItem['notes'] ?? null,
                        'receiving_employee' => $request->receiving_employee ?? null,
                        'processing_employee' => $request->processing_employee ?? null,
                        'intake_employee' => $intakeEmployeeVal,
                        'universal_waste_employee' => $intakeEmployeeVal,
                        'status' => $isDraft ? 'Draft' : 'Completed',
                        'scrap_quantity' => (int) ($uwItem['estimatedItemCount'] ?? 0),
                        'scrap_weight' => (float) ($uwItem['netWeight'] ?? 0),
                        'reuse_quantity' => 0,
                        'reuse_weight' => 0,
                        'transferred_quantity' => 0,
                        'photos_paths' => [], // Photos will be added per-item below
                    ];

                    // Handle photos for this specific item
                    if ($request->hasFile("photos_item_$index")) {
                        $photoPaths = [];
                        foreach ($request->file("photos_item_$index") as $photo) {
                            $mimeType = $photo->getMimeType() ?: $photo->getClientMimeType();
                            $base64Data = base64_encode(file_get_contents($photo->getRealPath()));
                            $dataUri = 'data:' . $mimeType . ';base64,' . $base64Data;
                            $photoPaths[] = $dataUri;
                        }
                        $itemData['photos_paths'] = $photoPaths;
                    }

                    $createdItem = UniversalWasteItem::create($itemData);
                    $createdItems[] = $createdItem;

                    \Log::info('ItemIntake UW: Created item #' . ($index + 1) . ' with ID ' . $createdItem->id);
                }

                // Sync pallet completion status
                if (!empty($selectedPalletNumber) && !$isDraft) {
                    app(\App\Services\PalletCompletionService::class)->syncForPallet($selectedPalletNumber);
                }
            });

            return response()->json([
                'success' => true,
                'message' => count($createdItems) . ' universal waste item(s) saved successfully!',
                'items_count' => count($createdItems),
                'redirect_url' => route('admin.universal-waste-entries.index'),
            ]);

        } catch (\Exception $e) {
            \Log::error('ItemIntake UW: Save failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to save universal waste items: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Save item
     */
    public function saveItem(Request $request)
    {
        // Log incoming request data
        \Log::info('ItemIntake: Received request', [
            'intake_type' => $request->intake_type,
            'barcode' => $request->barcode,
            'category' => $request->category,
            'brand' => $request->brand,
            'model' => $request->model,
            'has_uw_items_json' => !empty($request->input('universal_waste_items_json')),
        ]);

        if ($request->input('intake_type') === 'Repair Intake' || $request->input('intake_type') === 'Repair') {
            return $this->saveRepairIntake($request);
        }

        // Check if this is a Universal Waste intake with multiple items
        $isUniversalWasteIntake = in_array($request->intake_type, ['Universal Waste Intake', 'Universal Waste'], true);
        $uwItemsJson = $request->input('universal_waste_items_json');
        
        if ($isUniversalWasteIntake && !empty($uwItemsJson)) {
            return $this->saveUniversalWasteItems($request, $uwItemsJson);
        }

        // Determine model based on intake type
        $targetModel = match ($request->intake_type) {
            'Refurbishing Intake' => RefurbishingItem::class,
            'Universal Waste Intake' => UniversalWasteItem::class,
            'Data Destruction Intake' => DataDestructionItem::class,
            'Consignment Intake', 'Consignment' => ConsignmentItem::class,
            'IT Assets Intake', 'IT Assets' => ItAssetsItem::class,
            'eBay Product Intake', 'eBay Product' => EcommerceItem::class,
            default => EcommerceItem::class,
        };

        // Validation
        $validationRules = [
            'barcode' => 'required|string',
            'selected_pallet_id' => 'nullable|integer',
            'intake_type' => 'required|string',
            'category' => 'required|string|max:255',
            'sub_category' => 'nullable|string|max:255',
            'sub_sub_category' => 'nullable|string|max:255',
            'condition' => 'required|string|max:255',
            'grade' => 'nullable|string|max:255',
            'folder_type' => 'nullable|string|max:255',
            'estimated_value' => 'nullable|numeric',
            'weight' => 'nullable|numeric',
            'parcel_length' => 'nullable|numeric',
            'parcel_width' => 'nullable|numeric',
            'parcel_height' => 'nullable|numeric',
            'parcel_weight' => 'nullable|numeric',
            'quantity' => 'nullable|integer',
            'receiving_employee' => 'nullable|string|max:255',
            'processing_employee' => 'nullable|string|max:255',
            'intake_employee' => 'nullable|string|max:255',
            'ecommerce_employee' => 'nullable|string|max:255',
            'refurbishing_employee' => 'nullable|string|max:255',
            'universal_waste_employee' => 'nullable|string|max:255',
            'data_destruction_employee' => 'nullable|string|max:255',
            'put_away_location' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:255',
            'previous_asset_tag' => 'nullable|string|max:255',
            'manufacture_serial' => 'nullable|string|max:255',
            'itir_serial' => 'nullable|string|max:255',
            'estimated_item_count' => 'nullable|integer|min:0',
            'gross_weight' => 'nullable|numeric|min:0',
            'tare_weight' => 'nullable|numeric|min:0',
            'ebay_person' => 'nullable|string|max:255',
            'ebay_link' => 'nullable|string|max:2048',
            'website_link' => 'nullable|string|max:2048',
            'social_media_1' => 'nullable|string|max:2048',
            'notes' => 'nullable|string',
            'photos.*' => 'nullable|file|max:524288',
            'is_draft' => 'nullable',
            'status' => 'nullable|string|max:100',
            'entry_source' => 'nullable|in:dd,it',
            'entry_id' => 'nullable|integer',
            'entry_available_quantity' => 'nullable|integer|min:0',
            'entry_available_weight' => 'nullable|numeric|min:0',
        ];

        $validationRules['item_name'] = 'nullable|string';
        
        // Brand, model, and category validation based on intake type
        if (in_array($request->intake_type, ['eBay Product Intake', 'eBay Product'])) {
            $validationRules['brand'] = 'nullable|string';
            $validationRules['model'] = 'nullable|string';
            $validationRules['category'] = 'nullable|string|max:255';
        } else if (in_array($request->intake_type, ['Data Destruction Intake', 'Consignment Intake', 'Consignment', 'IT Assets Intake', 'IT Assets', 'Universal Waste Intake', 'Universal Waste'])) {
            $validationRules['brand'] = 'nullable|string';
            $validationRules['model'] = 'nullable|string';
            if (in_array($request->intake_type, ['Universal Waste Intake', 'Universal Waste'])) {
                $validationRules['category'] = 'nullable|string|max:255';
                $validationRules['condition'] = 'nullable|string|max:255';
            }
        } else {
            $validationRules['brand'] = 'required|string';
            $validationRules['model'] = 'required|string';
        }
        
        $validationRules['serial_number'] = 'nullable|string';

        try {
            $validated = $request->validate($validationRules);
            if (in_array($request->intake_type, ['eBay Product Intake', 'eBay Product']) && empty($validated['category'])) {
                $validated['category'] = 'eBay Product';
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('ItemIntake: Validation failed', ['errors' => $e->errors()]);
            $msg = 'Validation error: ' . implode(', ', \Illuminate\Support\Arr::flatten($e->errors()));
            if (str_contains($msg, 'failed to upload')) {
                $msg .= ' (File exceeds PHP upload_max_filesize=' . ini_get('upload_max_filesize') . ' / post_max_size=' . ini_get('post_max_size') . ')';
            }
            return response()->json([
                'success' => false,
                'message' => $msg,
                'errors' => $e->errors(),
            ], 422);
        }

        \Log::info('ItemIntake: Validation passed', $validated);

        try {
            $storedPhotoPaths = [];
            if ($request->hasFile('photos')) {
                $photos = $request->file('photos');
                \Log::info('ItemIntake: Received ' . count($photos) . ' photos');
                
                // Determine folder based on intake type (store directly under public/)
                $folderMap = [
                    'E-commerce Intake' => 'ecommerce',
                    'Refurbishing Intake' => 'refurbishing',
                    'Universal Waste Intake' => 'universal-waste',
                    'Data Destruction Intake' => 'data_destruction_files',
                    'Consignment Intake' => 'consignment_files',
                    'IT Assets Intake' => 'it_assets_files',
                ];
                $folder = $folderMap[$request->intake_type] ?? 'ecommerce';
                
                foreach ($photos as $photo) {
                    if ($photo->isValid()) {
                        $storedPhotoPaths[] = \App\Support\ThumbnailHelper::storeUploadedPhoto($photo, $folder);
                    }
                }
            } else {
                \Log::info('ItemIntake: No photos in request');
            }
            \Log::info('ItemIntake: Total photos stored: ' . count($storedPhotoPaths));

            \Log::info('ItemIntake: Creating item with data:', [
                'category' => $request->category,
                'model' => $targetModel,
            ]);

            $rawQuantity = $request->input('quantity');
            $enteredQuantity = ($rawQuantity === null || $rawQuantity === '') ? 1 : max(0, (int) $rawQuantity);
            $enteredWeight = max(0, (float) ($request->weight ?? 0));
            $selectedPalletId = $request->input('selected_pallet_id');

            DB::transaction(function () use (
                $request,
                $targetModel,
                $storedPhotoPaths,
                $enteredQuantity,
                $enteredWeight,
                $selectedPalletId
            ) {
                $selectedPalletNumber = null;

                if ($selectedPalletId) {
                    $pallet = Pallet::lockForUpdate()->find($selectedPalletId);

                    if ($pallet) {
                        $selectedPalletNumber = $pallet->barcode_number;
                        $entrySource = $request->input('entry_source');
                        $entryId = $request->input('entry_id');

                        if ($entrySource === 'dd' || $entrySource === 'it') {
                            // Available pool is the selected Data Destruction / IT Asset entry itself
                            $availableQuantity = (int) $request->input('entry_available_quantity', 0);
                            $availableWeight = (float) $request->input('entry_available_weight', 0);

                            if ($enteredQuantity > $availableQuantity) {
                                throw new \RuntimeException('Entered quantity exceeds available quantity for this entry.');
                            }

                            if ($enteredWeight > $availableWeight + 0.0001) {
                                throw new \RuntimeException('Entered weight exceeds available weight for this entry.');
                            }

                            // Update the source entry (subtract quantity/weight, update status if depleted)
                            if ($entryId) {
                                $sourceModel = $entrySource === 'dd' ? DataDestructionItem::class : ItAssetsItem::class;
                                $sourceEntry = $sourceModel::lockForUpdate()->find($entryId);
                                
                                if ($sourceEntry) {
                                    $newQuantity = max(0, $sourceEntry->quantity - $enteredQuantity);
                                    $newWeight = max(0.0, $sourceEntry->weight - $enteredWeight);
                                    
                                    $sourceEntry->quantity = $newQuantity;
                                    $sourceEntry->weight = $newWeight;
                                    
                                    // If quantity reaches 0, mark as Transferred
                                    if ($newQuantity <= 0) {
                                        $sourceEntry->status = 'Transferred Refurb/Ecommerce';
                                    }
                                    
                                    $sourceEntry->save();
                                }
                            }
                        } else {
                            $availability = $this->palletAvailability($pallet);
                            $availableQuantity = $availability['quantity'];
                            $availableWeight = $availability['weight'];

                            if ($enteredQuantity > $availableQuantity) {
                                throw new \RuntimeException('Entered quantity exceeds available processing quantity for this pallet.');
                            }

                            if ($enteredWeight > $availableWeight + 0.0001) {
                                throw new \RuntimeException('Entered weight exceeds available processing weight for this pallet.');
                            }

                            $isDraftSubmission = $request->boolean('is_draft') || strcasecmp((string) $request->input('status'), 'draft') === 0;
                            if (!$isDraftSubmission) {
                                $pallet->net_weight = max(0, $availableWeight - $enteredWeight);
                            }
                        }

                        if ($request->filled('receiving_employee')) {
                            $pallet->receiving_employee = $request->receiving_employee;
                        }
                        if ($request->filled('processing_employee')) {
                            $pallet->processing_employee = $request->processing_employee;
                        }
                        if ($request->filled('intake_employee')) {
                            $pallet->intake_employee = $request->intake_employee;
                        }
                        if ($request->filled('ecommerce_employee')) {
                            $pallet->ecommerce_employee = $request->ecommerce_employee;
                        }
                        if ($request->filled('refurbishing_employee')) {
                            $pallet->refurbishing_employee = $request->refurbishing_employee;
                        }
                        if ($request->filled('universal_waste_employee')) {
                            $pallet->universal_waste_employee = $request->universal_waste_employee;
                        }
                        if ($request->filled('data_destruction_employee')) {
                            $pallet->data_destruction_employee = $request->data_destruction_employee;
                        }
                        $pallet->save();
                    }
                }

                $intakeEmployeeVal = $request->intake_employee
                    ?? $request->ecommerce_employee
                    ?? $request->refurbishing_employee
                    ?? $request->universal_waste_employee
                    ?? $request->data_destruction_employee
                    ?? null;

                $nameVal = trim((string) ($request->item_name ?? ''));
                if ($nameVal === '') {
                    $nameVal = in_array($request->intake_type, ['Data Destruction Intake', 'Data Destruction'])
                        ? 'Data Destruction Item'
                        : (in_array($request->intake_type, ['Consignment Intake', 'Consignment']) ? 'Consignment Item' : (in_array($request->intake_type, ['IT Assets Intake', 'IT Assets'])
                            ? 'IT Assets Item'
                            : (in_array($request->intake_type, ['Universal Waste Intake', 'Universal Waste']) ? 'Universal Waste Item' : 'Unnamed Item')));
                }

                $categoryVal = trim((string) ($request->category ?? ''));
                if ($categoryVal === '' && in_array($request->intake_type, ['Universal Waste Intake', 'Universal Waste'], true)) {
                    $categoryVal = 'Universal Waste';
                }
                $conditionVal = trim((string) ($request->condition ?? ''));
                if ($conditionVal === '' && in_array($request->intake_type, ['Universal Waste Intake', 'Universal Waste'], true)) {
                    $conditionVal = 'Used';
                }

                $itemData = [
                    'intake_type' => $request->intake_type,
                    'barcode' => $request->barcode,
                    'name' => $nameVal,
                    'brand' => $request->brand,
                    'model' => $request->model,
                    'description' => mb_substr((string) ($request->description ?? ''), 0, 255) ?: null,
                    'serial_number' => $request->serial_number ?? null,
                    'category' => $categoryVal,
                    'sub_category' => $request->sub_category ?? null,
                    'sub_sub_category' => $request->sub_sub_category ?? null,
                    'category_id' => is_numeric($request->main_category) ? (int)$request->main_category : null,
                    'sub_category_id' => is_numeric($request->sub_category) ? (int)$request->sub_category : null,
                    'sub_sub_category_id' => is_numeric($request->sub_sub_category) ? (int)$request->sub_sub_category : null,
                    'condition' => $conditionVal,
                    'grade' => $request->grade,
                    'estimated_value' => (float) ($request->estimated_value ?? 0),
                    'weight' => $enteredWeight,
                    'quantity' => $enteredQuantity,
                    'pallet_number' => $selectedPalletNumber,
                    'pallet_id' => $selectedPalletId,
                    'item_placement' => $request->put_away_location ?? $request->item_placement ?? null,
                    'notes' => $request->notes ?? null,
                    'receiving_employee' => $request->receiving_employee ?? ($pallet->receiving_employee ?? null),
                    'processing_employee' => $request->processing_employee ?? ($pallet->processing_employee ?? null),
                    'intake_employee' => $intakeEmployeeVal,
                    'ecommerce_employee' => $request->ecommerce_employee ?? ($request->intake_type === 'E-commerce Intake' ? $intakeEmployeeVal : null),
                    'refurbishing_employee' => $request->refurbishing_employee ?? ($request->intake_type === 'Refurbishing Intake' ? $intakeEmployeeVal : null),
                    'universal_waste_employee' => $request->universal_waste_employee ?? ($request->intake_type === 'Universal Waste Intake' ? $intakeEmployeeVal : null),
                    'data_destruction_employee' => $request->data_destruction_employee ?? ($request->intake_type === 'Data Destruction Intake' ? $intakeEmployeeVal : null),
                    'it_assets_employee' => $request->it_assets_employee ?? (in_array($request->intake_type, ['IT Assets Intake', 'IT Assets']) ? $intakeEmployeeVal : null),
                    'consignment_employee' => $request->consignment_employee ?? (in_array($request->intake_type, ['Consignment Intake', 'Consignment']) ? $intakeEmployeeVal : null),
                    'photos_paths' => $storedPhotoPaths,
                    'status' => ($enteredQuantity <= 0) ? 'Completed' : 'Recieved',
                ];

                // Parcel dimensions only apply to Refurb/E-commerce intake items
                if (in_array($targetModel, [RefurbishingItem::class, EcommerceItem::class], true)) {
                    $itemData['parcel_length'] = $request->input('parcel_length') !== null ? (float) $request->input('parcel_length') : null;
                    $itemData['parcel_width'] = $request->input('parcel_width') !== null ? (float) $request->input('parcel_width') : null;
                    $itemData['parcel_height'] = $request->input('parcel_height') !== null ? (float) $request->input('parcel_height') : null;
                    $itemData['parcel_weight'] = $request->input('parcel_weight') !== null ? (float) $request->input('parcel_weight') : null;
                }

                $isDraft = $request->boolean('is_draft') || strcasecmp((string) $request->input('status'), 'draft') === 0;
                $savedAsDraft = (bool) $isDraft;

                if (in_array($request->intake_type, ['Universal Waste Intake', 'Universal Waste'], true) || $targetModel === UniversalWasteItem::class) {
                    $itemData['status'] = $savedAsDraft ? 'Draft' : 'Completed';
                    $itemData['scrap_quantity'] = $enteredQuantity;
                    $itemData['scrap_weight'] = $enteredWeight;
                    $itemData['reuse_quantity'] = 0;
                    $itemData['reuse_weight'] = 0;
                    $itemData['previous_asset_tag'] = mb_substr((string) ($request->input('previous_asset_tag') ?? ''), 0, 255) ?: null;
                    $itemData['manufacture_serial'] = mb_substr((string) ($request->input('manufacture_serial') ?? ''), 0, 255) ?: null;
                    $itemData['itir_serial'] = mb_substr((string) ($request->input('itir_serial') ?? $request->input('serial_number') ?? ''), 0, 255) ?: null;
                    $itemData['estimated_item_count'] = $request->filled('estimated_item_count') ? (int) $request->input('estimated_item_count') : $enteredQuantity;
                    $itemData['gross_weight'] = $request->filled('gross_weight') ? (float) $request->input('gross_weight') : null;
                    $itemData['tare_weight'] = $request->filled('tare_weight') ? (float) $request->input('tare_weight') : null;
                } elseif (in_array($request->intake_type, ['Data Destruction Intake', 'Data Destruction', 'Consignment Intake', 'Consignment', 'IT Assets Intake', 'IT Assets'], true) || in_array($targetModel, [DataDestructionItem::class, ConsignmentItem::class, ItAssetsItem::class], true)) {
                    // Data Destruction and IT Assets items - save the serial numbers.
                    // Column names differ: data_destruction_items uses previous_asset_tag / manufacture_serial,
                    // it_assets_items uses previous_asset_tag_sn / manufacture_serial_number.
                    $prevAssetTagVal = mb_substr((string) ($request->input('previous_asset_tag_sn') ?? $request->input('previous_asset_tag') ?? ''), 0, 255) ?: null;
                    $mfgSerialVal = mb_substr((string) ($request->input('manufacture_serial_number') ?? $request->input('manufacture_serial') ?? ''), 0, 255) ?: null;
                    if ($targetModel === DataDestructionItem::class || $targetModel === ConsignmentItem::class) {
                        $itemData['previous_asset_tag'] = $prevAssetTagVal;
                        $itemData['manufacture_serial'] = $mfgSerialVal;
                    } else {
                        $itemData['previous_asset_tag_sn'] = $prevAssetTagVal;
                        $itemData['manufacture_serial_number'] = $mfgSerialVal;
                    }
                    $itemData['itir_serial'] = mb_substr((string) ($request->input('itir_serial') ?? $request->input('serial_number') ?? ''), 0, 255) ?: null;
                    if ($savedAsDraft) {
                        $itemData['status'] = 'Draft';
                    }
                } elseif ($savedAsDraft) {
                    $itemData['status'] = 'Draft';
                }

                $createdInventoryItem = $targetModel::create($itemData);

                if (!empty($selectedPalletNumber) && !$savedAsDraft) {
                    app(\App\Services\PalletCompletionService::class)->syncForPallet($selectedPalletNumber);
                }

                // If intake_type is eBay Product Intake, also create eBay product disk metadata so it appears in /admin/ebay-products
                if (in_array($request->intake_type, ['eBay Product Intake', 'eBay Product'])) {
                    try {
                        $folderName = trim($request->item_name ?: ($request->brand . ' ' . $request->model));
                        if (empty($folderName)) {
                            $folderName = 'eBay Item ' . $request->barcode;
                        }
                        $slug = \Illuminate\Support\Str::slug($folderName) ?: 'product';
                        $baseFolder = date('Ymd_His') . '_' . $slug;
                        $folder = $baseFolder;
                        $ebayBasePath = public_path('ebay-product');
                        \Illuminate\Support\Facades\File::ensureDirectoryExists($ebayBasePath, 0755);

                        $counter = 2;
                        while (\Illuminate\Support\Facades\File::exists($ebayBasePath . DIRECTORY_SEPARATOR . $folder)) {
                            $folder = $baseFolder . '_' . $counter;
                            $counter++;
                        }

                        $folderPath = $ebayBasePath . DIRECTORY_SEPARATOR . $folder;
                        \Illuminate\Support\Facades\File::makeDirectory($folderPath, 0755, true);

                        // Copy photos into ebay-product folder
                        $ebayImages = [];
                        foreach ($storedPhotoPaths as $pIndex => $pPath) {
                            $fullSource = public_path($pPath);
                            if (\Illuminate\Support\Facades\File::isFile($fullSource)) {
                                $ext = pathinfo($fullSource, PATHINFO_EXTENSION);
                                $destFilename = sprintf('%02d_%s.%s', $pIndex + 1, 'photo', $ext);
                                \Illuminate\Support\Facades\File::copy($fullSource, $folderPath . DIRECTORY_SEPARATOR . $destFilename);
                                $ebayImages[] = [
                                    'filename' => $destFilename,
                                    'original_name' => basename($fullSource),
                                    'size' => \Illuminate\Support\Facades\File::size($folderPath . DIRECTORY_SEPARATOR . $destFilename),
                                    'uploaded_at' => date('c'),
                                ];
                            }
                        }

                        $metadata = [
                            'folder' => $folder,
                            'barcode' => $request->barcode,
                            'product_no' => $createdInventoryItem->id,
                            'inventory_id' => $createdInventoryItem->id,
                            'folder_name' => $folderName,
                            'condition' => $request->condition ?? 'New',
                            'grade' => $request->grade ?? '',
                            'folder_type' => $request->folder_type ?? 'Ebay',
                            'category' => $request->category ?? '',
                            'sub_category' => $request->sub_category ?? '',
                            'sub_sub_category' => $request->sub_sub_category ?? '',
                            'category_id' => is_numeric($request->main_category) ? (int) $request->main_category : null,
                            'sub_category_id' => is_numeric($request->sub_category) ? (int) $request->sub_category : null,
                            'sub_sub_category_id' => is_numeric($request->sub_sub_category) ? (int) $request->sub_sub_category : null,
                            'location' => trim($request->put_away_location ?? $request->location ?? ''),
                            'quantity' => (int) $enteredQuantity,
                            'weight' => (float) $enteredWeight,
                            'parcel_length' => $request->parcel_length !== null ? (float) $request->parcel_length : '',
                            'parcel_width' => $request->parcel_width !== null ? (float) $request->parcel_width : '',
                            'parcel_height' => $request->parcel_height !== null ? (float) $request->parcel_height : '',
                            'parcel_weight' => $request->parcel_weight !== null ? (float) $request->parcel_weight : '',
                            'value' => (float) ($request->estimated_value ?? 0),
                            'estimated_value' => (float) ($request->estimated_value ?? 0),
                            'serial_number' => trim($request->serial_number ?? ''),
                            'notes' => trim($request->notes ?? ''),
                            'status' => $savedAsDraft ? 'Draft' : 'Received',
                            'marked' => 'remaining',
                            'user' => trim($request->ebay_person ?? $request->intake_employee ?? $request->receiving_employee ?? ''),
                            'person' => trim($request->ebay_person ?? ''),
                            'intake_employee' => trim($request->intake_employee ?? ''),
                            'ebay_link' => trim($request->ebay_link ?? ''),
                            'website_link' => trim($request->website_link ?? ''),
                            'social_media_1' => trim($request->social_media_1 ?? ''),
                            'social_media_2' => '',
                            'social_media_3' => '',
                            'images' => $ebayImages,
                            'created_at' => date('c'),
                            'updated_at' => date('c'),
                        ];

                        \Illuminate\Support\Facades\File::put(
                            $folderPath . DIRECTORY_SEPARATOR . 'metadata.json',
                            json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                        );
                        \Illuminate\Support\Facades\Cache::forget('ebay_products_disk_index');
                        \Illuminate\Support\Facades\Cache::forget('ebay_products_stats');
                    } catch (\Exception $e) {
                        \Log::error('ItemIntake: Failed to create eBay product disk metadata: ' . $e->getMessage());
                    }
                }
            });

            \Illuminate\Support\Facades\Cache::forget('processing_intake_stats');

            // Generate barcode image for success screen
            $barcodeBase64 = '';
            try {
                $generator = new BarcodeGeneratorPNG();
                $barcodeBase64 = base64_encode(
                    $generator->getBarcode($request->barcode, $generator::TYPE_CODE_128)
                );
            } catch (\Exception $e) {
                // Silent fail on barcode generation for display
            }

            $redirectUrl = match ($request->intake_type) {
                'Refurbishing Intake', 'Refurbishing' => route('admin.refurbishing-entries.index'),
                'Universal Waste Intake', 'Universal Waste' => route('admin.universal-waste-entries.index'),
                'Data Destruction Intake', 'Data Destruction' => route('admin.data-destruction-entries.index'),
                'Consignment Intake', 'Consignment' => route('admin.consignment-entries.index'),
                'IT Assets Intake', 'IT Assets' => route('admin.it-assets-entries.index'),
                'E-commerce Intake', 'Ecommerce Intake' => route('admin.ecommerce-entries.index'),
                'eBay Product Intake', 'eBay Product', 'Refurbished Intake', 'Refurbished/ECommerce intake', 'Refurbished/ECommerce Intake', 'Refurb/E-commerce Intake', 'Refurb/E-Commerce Intake' => route('admin.ebay-products.index'),
                default => route('admin.ebay-products.index'),
            };

            $isDraft = $request->boolean('is_draft') || strcasecmp((string) $request->input('status'), 'draft') === 0;
            $isDraftIntakeType = in_array($request->intake_type, [
                'Data Destruction Intake', 'Data Destruction',
                'Consignment Intake', 'Consignment',
                'IT Assets Intake', 'IT Assets',
                'Universal Waste Intake', 'Universal Waste'
            ], true);
            $savedAsDraft = ($isDraft && $isDraftIntakeType);

            $successMsg = $savedAsDraft ? 'Item saved as draft successfully!' : 'Item saved successfully!';
            session()->flash('message', $successMsg);

            return response()->json([
                'success' => true,
                'message' => $successMsg . ' ' . count($storedPhotoPaths) . ' photo(s) uploaded.',
                'status' => $savedAsDraft ? 'Draft' : null,
                'is_draft' => $savedAsDraft,
                'barcode' => $request->barcode,
                'barcodeBase64' => $barcodeBase64,
                'photosCount' => count($storedPhotoPaths),
                'redirect_url' => $redirectUrl,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get pallets list
     */
    public function getPallets()
    {
        $pallets = Pallet::latest()->get(['id', 'barcode_number']);
        return response()->json([
            'success' => true,
            'pallets' => $pallets,
        ]);
    }

    /**
     * Get pallet details by ID
     */
    public function getPalletDetails($id)
    {
        $pallet = Pallet::select([
            'id', 'barcode_number', 'client_id', 'job_no', 'description',
            'put_away_location', 'marketing_reference', 'receiving_employee',
            'processing_employee', 'status', 'estimated_count', 'gross_weight',
            'tare_weight', 'net_weight', 'reuse_quantity', 'reuse_weight',
            'notes', 'created_at', 'updated_at',
        ])->findOrFail($id);
        $availability = $this->palletAvailability($pallet);

        $data = $pallet->toArray();
        $data['remaining_quantity'] = $availability['quantity'];
        $data['remaining_weight'] = $availability['weight'];

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    private function palletAvailability(Pallet $pallet): array
    {
        $assigned = $this->assignedPalletTotals($pallet);
        $processingScrapQuantity = $this->processingScrapQuantity($pallet);
        $processingScrapWeight = $this->processingScrapWeight($pallet);

        return [
            'quantity' => max(0, $this->palletBaseQuantity($pallet) - $processingScrapQuantity - $assigned['quantity']),
            'weight' => max(0.0, $this->palletBaseWeight($pallet, $assigned['weight']) - $processingScrapWeight - $assigned['weight']),
        ];
    }

    private function assignedPalletTotals(Pallet $pallet): array
    {
        $palletId = $pallet->id;
        $barcode = trim((string) ($pallet->barcode_number ?? ''));

        if (!$palletId && $barcode === '') {
            return ['records' => 0, 'quantity' => 0, 'weight' => 0.0];
        }

        $totals = ['records' => 0, 'quantity' => 0, 'weight' => 0.0];

        $schemaCache = [
            'ecommerce_items' => ['barcode' => 'pallet_number', 'pallet_id' => true, 'weight' => true, 'deleted_at' => true],
            'refurbishing_items' => ['barcode' => 'pallet_number', 'pallet_id' => true, 'weight' => true, 'deleted_at' => true],
            'universal_waste_items' => ['barcode' => 'pallet_number', 'pallet_id' => true, 'weight' => true, 'deleted_at' => true],
            'data_destruction_items' => ['barcode' => 'pallet_number', 'pallet_id' => true, 'weight' => true, 'deleted_at' => true],
            'it_assets_items' => ['barcode' => 'pallet_number', 'pallet_id' => true, 'weight' => true, 'deleted_at' => true],
            'consignment_items' => ['barcode' => 'pallet_number', 'pallet_id' => true, 'weight' => true, 'deleted_at' => true],
            'repair_entries' => ['barcode' => 'pallet_info', 'pallet_id' => false, 'weight' => false, 'deleted_at' => true],
        ];

        foreach ($schemaCache as $table => $meta) {
            $barcodeCol = $meta['barcode'];
            $weightExpr = $meta['weight']
                ? 'COALESCE(SUM(weight), 0) as weight'
                : '0.0 as weight';

            // Query by pallet_id first (precise), fall back to barcode column for legacy items
            $query = DB::table($table)
                ->selectRaw('COUNT(*) as records')
                ->selectRaw('COALESCE(SUM(quantity), 0) as quantity')
                ->selectRaw($weightExpr);

            if ($meta['deleted_at']) {
                $query->whereNull('deleted_at');
            }

            // Exclude Draft items until their status changes from Draft
            $query->where(function ($sq) {
                $sq->whereNull('status')
                   ->orWhereRaw("LOWER(TRIM(status)) != 'draft'");
            });

            if ($palletId && $meta['pallet_id']) {
                $query->where(function ($q) use ($palletId, $barcode, $barcodeCol) {
                    $q->where('pallet_id', $palletId);
                    // Also include legacy items (no pallet_id) that match by barcode
                    if ($barcode !== '') {
                        $q->orWhere(function ($sq) use ($barcode, $barcodeCol) {
                            $sq->whereNull('pallet_id')
                               ->where($barcodeCol, $barcode);
                        });
                    }
                });
            } else {
                // No pallet_id column yet, fall back to barcode matching
                if ($barcode !== '') {
                    $query->where($barcodeCol, $barcode);
                } else {
                    continue;
                }
            }

            $row = $query->first();

            $totals['records'] += (int) ($row->records ?? 0);
            $totals['quantity'] += (int) ($row->quantity ?? 0);
            $totals['weight'] += (float) ($row->weight ?? 0);
        }

        return $totals;
    }

    private function palletBaseQuantity(Pallet $pallet): int
    {
        return max(0, (int) ($pallet->estimated_count ?? 0));
    }

    private function palletBaseWeight(Pallet $pallet, float $assignedWeight = 0.0): float
    {
        $grossWeight = max(0, (float) ($pallet->gross_weight ?? 0));
        $tareWeight = max(0, (float) ($pallet->tare_weight ?? 0));
        $baseWeight = max(0, $grossWeight - $tareWeight);

        if ($baseWeight > 0) {
            return $baseWeight;
        }

        return max(0, $this->remainingPalletWeight($pallet) + $this->processingScrapWeight($pallet) + max(0.0, $assignedWeight));
    }

    private function remainingPalletWeight(Pallet $pallet): float
    {
        $currentNetWeight = max(0, (float) ($pallet->net_weight ?? 0));
        $reuseWeight = $this->processingScrapWeight($pallet);
        $grossWeight = max(0, (float) ($pallet->gross_weight ?? 0));
        $tareWeight = max(0, (float) ($pallet->tare_weight ?? 0));
        $originalNetWeight = max(0, $grossWeight - $tareWeight);

        if ($reuseWeight > 0 && $originalNetWeight > 0 && abs($currentNetWeight - $originalNetWeight) < 0.01) {
            return max(0, $currentNetWeight - $reuseWeight);
        }

        return $currentNetWeight;
    }

    private function processingScrapQuantity(Pallet $pallet): int
    {
        return max(0, (int) ($pallet->reuse_quantity ?? 0));
    }

    private function processingScrapWeight(Pallet $pallet): float
    {
        return max(0.0, (float) ($pallet->reuse_weight ?? 0));
    }
}
