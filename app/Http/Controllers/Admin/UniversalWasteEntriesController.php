<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UniversalWasteItem;
use App\Models\Pallet;
use App\Models\Inventory;
use App\Store\Models\Category;
use App\Services\ItemReuseAdjustmentService;
use App\Services\PalletCompletionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Picqer\Barcode\BarcodeGeneratorPNG;

class UniversalWasteEntriesController extends Controller
{
    /**
     * Display all Universal Waste Items with filtering and pagination
     */
    public function index()
    {
        $pallets_list = Pallet::orderBy('barcode_number', 'desc')->limit(100)->get();
        $employees = \App\Models\Employee::where('is_resigned', 0)->orderBy('name')->get();
        if ($employees->isEmpty()) {
            $employees = \App\Models\User::orderBy('name')->get();
        }
        return view('admin.intake.universal-waste.index', compact('pallets_list', 'employees'));
    }

    /**
     * Get paginated items with filtering
     */
    public function loadData(Request $request)
    {
        $search = $request->get('search', '');
        $statusFilter = $request->get('statusFilter', '');
        $palletFilter = $request->get('palletFilter', '');
        $categoryFilter = $request->get('categoryFilter', '');
        $page = $request->get('page', 1);
        $perPage = 10;

        $query = UniversalWasteItem::with(['pallet.client']);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('barcode', 'like', '%' . $search . '%')
                    ->orWhere('pallet_number', 'like', '%' . $search . '%')
                    ->orWhereHas('pallet.client', function ($cq) use ($search) {
                        $cq->where('company', 'like', '%' . $search . '%')
                            ->orWhere('name', 'like', '%' . $search . '%');
                    });
            });
        }

        if (!empty($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        if (!empty($palletFilter)) {
            $query->where('pallet_number', $palletFilter);
        }

        if (!empty($categoryFilter)) {
            $query->where('category', $categoryFilter);
        }

        $items = $query->latest()->paginate($perPage, ['*'], 'page', $page);

        // Bulk-preload pallets referenced by pallet_number to avoid N+1 queries
        $missingNumbers = $items->getCollection()
            ->filter(fn ($i) => !$i->pallet && $i->pallet_number)
            ->pluck('pallet_number')->filter()->unique()->values();
        $palletMap = [];
        if ($missingNumbers->isNotEmpty()) {
            $palletMap = \App\Models\Pallet::withTrashed()->with('client')
                ->whereIn('barcode_number', $missingNumbers->all())
                ->get()->keyBy('barcode_number');
        }

        $items->getCollection()->transform(function ($item) use ($palletMap) {
            $pallet = $item->pallet;
            if (!$pallet && $item->pallet_number && isset($palletMap[$item->pallet_number])) {
                $pallet = $palletMap[$item->pallet_number];
            }
            $item->company_name = $pallet && $pallet->client ? ($pallet->client->company ?: $pallet->client->name) : 'N/A';
            $item->client_name = $pallet && $pallet->client ? ($pallet->client->name ?: 'N/A') : 'N/A';
            $item->pallet_job_no = $pallet ? ($pallet->job_no ?? null) : null;
            $item->photos_paths = \App\Support\ThumbnailHelper::mapCachedUrls($item->photos_paths);
            return $item;
        });

        return response()->json([
            'items' => $items->items(),
            'total' => $items->total(),
            'per_page' => $items->perPage(),
            'current_page' => $items->currentPage(),
            'last_page' => $items->lastPage(),
        ]);
    }

    /**
     * Get statistics
     */
    public function getStats()
    {
        // Single query with GROUP BY instead of 5 separate COUNT queries
        $statusCounts = UniversalWasteItem::selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $stats = [
            ['label' => 'Draft', 'value' => $statusCounts['Draft'] ?? 0, 'color' => 'text-slate-500'],
            ['label' => 'Received', 'value' => ($statusCounts['Received'] ?? 0) + ($statusCounts['Recieved'] ?? 0), 'color' => 'text-emerald-600'],
            ['label' => 'Processing', 'value' => $statusCounts['In Progress'] ?? 0, 'color' => 'text-orange-500'],
            ['label' => 'Ready', 'value' => ($statusCounts['Ready'] ?? 0) + ($statusCounts['Ready for Inventory'] ?? 0), 'color' => 'text-blue-500'],
            ['label' => 'Completed', 'value' => $statusCounts['Completed'] ?? 0, 'color' => 'text-purple-500'],
        ];

        return response()->json($stats);
    }

    /**
     * Generate a new barcode for inventory items (AJAX)
     */
    public function generateInventoryBarcode()
    {
        try {
            $number = 'INV-' . mt_rand(1000000000, 9999999999);
            $generator = new BarcodeGeneratorPNG();

            $barcodeData = $generator->getBarcode($number, $generator::TYPE_CODE_128, 2, 30);
            $base64 = base64_encode($barcodeData);

            return response()->json([
                'success' => true,
                'number' => $number,
                'base64' => 'data:image/png;base64,' . $base64
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Show view page (not modal)
     */
    public function viewPage($itemId)
    {
        try {
            $item = UniversalWasteItem::findOrFail($itemId);
            
            // Fetch related items - only new multi-item records (with suffix like -1, -2)
            // or return single item if it's a legacy record (no suffix)
            $relatedItems = [];
            if (!empty($item->barcode)) {
                // Check if this barcode has a suffix like -1, -2 (new multi-item format)
                if (preg_match('/-\d+$/', $item->barcode)) {
                    // Extract parent barcode (remove -1, -2, etc)
                    $parentBarcode = preg_replace('/-\d+$/', '', $item->barcode);
                    // Fetch all items with same parent barcode (all items from same form submission)
                    $relatedItems = UniversalWasteItem::where('barcode', 'like', $parentBarcode . '-%')
                        ->orderBy('barcode', 'asc')
                        ->get()
                        ->toArray();
                } else {
                    // Legacy single item - return only this item
                    $relatedItems = [$item->toArray()];
                }
            } else {
                // No barcode - return only this item
                $relatedItems = [$item->toArray()];
            }
            
            // Enrich all items with pallet info
            $pallet = null;
            if (!empty($item->pallet_number)) {
                $pallet = Pallet::where('barcode_number', $item->pallet_number)->first();
            }
            
            foreach ($relatedItems as &$relItem) {
                if ($pallet) {
                    if (empty($relItem['receiving_employee']) && !empty($pallet->receiving_employee)) {
                        $relItem['receiving_employee'] = $pallet->receiving_employee;
                    }
                    if (empty($relItem['processing_employee']) && !empty($pallet->processing_employee)) {
                        $relItem['processing_employee'] = $pallet->processing_employee;
                    }
                    $palletIntakeEmp = $pallet->intake_employee ?? $pallet->universal_waste_employee ?? null;
                    if (empty($relItem['universal_waste_employee']) && empty($relItem['intake_employee']) && !empty($palletIntakeEmp)) {
                        $relItem['universal_waste_employee'] = $palletIntakeEmp;
                        $relItem['intake_employee'] = $palletIntakeEmp;
                    }
                }
            }
            
            // Cache categories for 1 hour to avoid repeated queries
            $rootCategories = \Cache::remember('universal_waste_categories', 3600, function () {
                return Category::whereNull('parent_id')->orderBy('name')->with('children.children')->get();
            });
            
            return view('admin.intake.universal-waste.view', [
                'items' => $relatedItems,
                'categories' => $rootCategories
            ]);
        } catch (\Exception $e) {
            return redirect()->route('admin.universal-waste-entries.index')
                ->with('error', 'Item not found: ' . $e->getMessage());
        }
    }

    /**
     * Show edit page (not modal)
     */
    public function editPage($itemId)
    {
        try {
            $item = UniversalWasteItem::findOrFail($itemId);
            
            // Fetch related items - only new multi-item records (with suffix like -1, -2)
            // or return single item if it's a legacy record (no suffix)
            $relatedItems = [];
            if (!empty($item->barcode)) {
                // Check if this barcode has a suffix like -1, -2 (new multi-item format)
                if (preg_match('/-\d+$/', $item->barcode)) {
                    // Extract parent barcode (remove -1, -2, etc)
                    $parentBarcode = preg_replace('/-\d+$/', '', $item->barcode);
                    // Fetch all items with same parent barcode (all items from same form submission)
                    $relatedItems = UniversalWasteItem::where('barcode', 'like', $parentBarcode . '-%')
                        ->orderBy('barcode', 'asc')
                        ->get()
                        ->toArray();
                } else {
                    // Legacy single item - return only this item
                    $relatedItems = [$item->toArray()];
                }
            } else {
                // No barcode - return only this item
                $relatedItems = [$item->toArray()];
            }
            
            // Enrich all items with pallet info
            $pallet = null;
            if (!empty($item->pallet_number)) {
                $pallet = Pallet::where('barcode_number', $item->pallet_number)->first();
            }
            
            foreach ($relatedItems as &$relItem) {
                if ($pallet) {
                    if (empty($relItem['receiving_employee']) && !empty($pallet->receiving_employee)) {
                        $relItem['receiving_employee'] = $pallet->receiving_employee;
                    }
                    if (empty($relItem['processing_employee']) && !empty($pallet->processing_employee)) {
                        $relItem['processing_employee'] = $pallet->processing_employee;
                    }
                    $palletIntakeEmp = $pallet->intake_employee ?? $pallet->universal_waste_employee ?? null;
                    if (empty($relItem['universal_waste_employee']) && empty($relItem['intake_employee']) && !empty($palletIntakeEmp)) {
                        $relItem['universal_waste_employee'] = $palletIntakeEmp;
                        $relItem['intake_employee'] = $palletIntakeEmp;
                    }
                }
            }
            
            // Cache categories for 1 hour to avoid repeated queries
            $rootCategories = \Cache::remember('universal_waste_categories', 3600, function () {
                return Category::whereNull('parent_id')->orderBy('name')->with('children.children')->get();
            });
            
            return view('admin.intake.universal-waste.edit', [
                'items' => $relatedItems,
                'categories' => $rootCategories
            ]);
        } catch (\Exception $e) {
            return redirect()->route('admin.universal-waste-entries.index')
                ->with('error', 'Item not found: ' . $e->getMessage());
        }
    }

    /**
     * Load edit modal data
     */
    public function loadEditModal($itemId)
    {
        try {
            $item = UniversalWasteItem::findOrFail($itemId);
            
            // Fetch related items - only new multi-item records (with suffix like -1, -2)
            // or return single item if it's a legacy record (no suffix)
            $relatedItems = [];
            if (!empty($item->barcode)) {
                // Check if this barcode has a suffix like -1, -2 (new multi-item format)
                if (preg_match('/-\d+$/', $item->barcode)) {
                    // Extract parent barcode (remove -1, -2, etc)
                    $parentBarcode = preg_replace('/-\d+$/', '', $item->barcode);
                    // Fetch all items with same parent barcode (all items from same form submission)
                    $relatedItems = UniversalWasteItem::where('barcode', 'like', $parentBarcode . '-%')
                        ->orderBy('barcode', 'asc')
                        ->get()
                        ->toArray();
                } else {
                    // Legacy single item - return only this item
                    $relatedItems = [$item->toArray()];
                }
            } else {
                // No barcode - return only this item
                $relatedItems = [$item->toArray()];
            }
            
            // Enrich all items with pallet info
            $pallet = null;
            if (!empty($item->pallet_number)) {
                $pallet = Pallet::where('barcode_number', $item->pallet_number)->first();
            }
            
            foreach ($relatedItems as &$relItem) {
                if ($pallet) {
                    if (empty($relItem['receiving_employee']) && !empty($pallet->receiving_employee)) {
                        $relItem['receiving_employee'] = $pallet->receiving_employee;
                    }
                    if (empty($relItem['processing_employee']) && !empty($pallet->processing_employee)) {
                        $relItem['processing_employee'] = $pallet->processing_employee;
                    }
                    $palletIntakeEmp = $pallet->intake_employee ?? $pallet->universal_waste_employee ?? null;
                    if (empty($relItem['universal_waste_employee']) && empty($relItem['intake_employee']) && !empty($palletIntakeEmp)) {
                        $relItem['universal_waste_employee'] = $palletIntakeEmp;
                        $relItem['intake_employee'] = $palletIntakeEmp;
                    }
                }
            }
            
            $pallets = Pallet::orderBy('barcode_number', 'asc')->get();

            return response()->json([
                'success' => true,
                'item' => $item,
                'items' => $relatedItems,
                'pallets' => $pallets
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to load edit form: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update item
     */
    public function update(Request $request, $itemId)
    {
        try {
            $item = UniversalWasteItem::findOrFail($itemId);
            $previousPalletNumber = $item->pallet_number;

            $validated = $request->validate([
                'name' => 'required|string',
                'brand' => 'nullable|string',
                'model' => 'nullable|string',
                'description' => 'nullable|string|max:255',
                'serial_number' => 'nullable|string',
                'previous_asset_tag' => 'nullable|string|max:255',
                'manufacture_serial' => 'nullable|string|max:255',
                'itir_serial' => 'nullable|string|max:255',
                'estimated_item_count' => 'nullable|integer|min:0',
                'gross_weight' => 'nullable|numeric|min:0',
                'tare_weight' => 'nullable|numeric|min:0',
                'category' => 'required|string',
                'sub_category' => 'nullable|string|max:255',
                'sub_sub_category' => 'nullable|string|max:255',
                'category_id' => 'nullable|integer',
                'sub_category_id' => 'nullable|integer',
                'sub_sub_category_id' => 'nullable|integer',
                'condition' => 'nullable|string',
                'estimated_value' => 'required|numeric|min:0',
                'weight' => 'nullable|numeric|min:0',
                'reuse_weight' => 'nullable|numeric|min:0',
                'scrap_weight' => 'nullable|numeric|min:0',
                'quantity' => 'required|integer|min:0',
                'reuse_quantity' => 'nullable|integer|min:0',
                'scrap_quantity' => 'nullable|integer|min:0',
                'pallet_number' => 'nullable|string',
                'item_placement' => 'nullable|string',
                'receiving_employee' => 'nullable|string|max:255',
                'processing_employee' => 'nullable|string|max:255',
                'universal_waste_employee' => 'nullable|string|max:255',
                'intake_employee' => 'nullable|string|max:255',
                'notes' => 'nullable|string',
            ]);

            $normalized = ItemReuseAdjustmentService::normalize([
                'quantity' => $validated['quantity'],
                'reuse_quantity' => $validated['reuse_quantity'] ?? 0,
                'scrap_quantity' => $validated['scrap_quantity'] ?? 0,
                'transferred_quantity' => $item->transferred_quantity ?? 0,
                'weight' => $validated['weight'] ?? 0,
                'reuse_weight' => $validated['reuse_weight'] ?? 0,
                'scrap_weight' => $validated['scrap_weight'] ?? 0,
            ]);
            $sanitizedPalletNumber = trim((string) ($validated['pallet_number'] ?? ''));
            if (in_array(strtolower($sanitizedPalletNumber), ['', 'undefined', 'null'], true)) {
                $sanitizedPalletNumber = null;
            }

            $wasteEmpVal = $validated['universal_waste_employee'] ?? $request->universal_waste_employee ?? $validated['intake_employee'] ?? $request->intake_employee;

            $photosPaths = $item->photos_paths ?? [];
            if (!is_array($photosPaths)) {
                $photosPaths = [];
            }
            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $photo) {
                    if ($photo && $photo->isValid()) {
                        $mimeType = $photo->getMimeType() ?: $photo->getClientMimeType();
                        $base64Data = base64_encode(file_get_contents($photo->getRealPath()));
                        $photosPaths[] = 'data:' . $mimeType . ';base64,' . $base64Data;
                    }
                }
            }

            $item->update([
                'name' => $validated['name'],
                'brand' => $validated['brand'] ?? '',
                'model' => $validated['model'] ?? '',
                'description' => $validated['description'] ?? $item->description,
                'serial_number' => $validated['serial_number'] ?? '',
                'previous_asset_tag' => $validated['previous_asset_tag'] ?? $item->previous_asset_tag,
                'manufacture_serial' => $validated['manufacture_serial'] ?? $item->manufacture_serial,
                'itir_serial' => $validated['itir_serial'] ?? ($validated['serial_number'] ?? $item->itir_serial),
                'estimated_item_count' => $validated['estimated_item_count'] ?? $item->estimated_item_count,
                'gross_weight' => $validated['gross_weight'] ?? $item->gross_weight,
                'tare_weight' => $validated['tare_weight'] ?? $item->tare_weight,
                'category' => $validated['category'],
                'sub_category' => $validated['sub_category'] ?? '',
                'sub_sub_category' => $validated['sub_sub_category'] ?? '',
                'category_id' => $validated['category_id'] ?? null,
                'sub_category_id' => $validated['sub_category_id'] ?? null,
                'sub_sub_category_id' => $validated['sub_sub_category_id'] ?? null,
                'condition' => $validated['condition'] ?? $item->condition,
                'estimated_value' => $validated['estimated_value'],
                'weight' => $normalized['weight'],
                'reuse_weight' => $normalized['reuse_weight'],
                'scrap_weight' => $normalized['scrap_weight'] ?? 0,
                'quantity' => $normalized['quantity'],
                'reuse_quantity' => $normalized['reuse_quantity'],
                'scrap_quantity' => $normalized['scrap_quantity'] ?? 0,
                'transferred_quantity' => $normalized['transferred_quantity'],
                'pallet_number' => $sanitizedPalletNumber,
                'item_placement' => $validated['item_placement'] ?? '',
                'receiving_employee' => $validated['receiving_employee'] ?? $request->receiving_employee,
                'processing_employee' => $validated['processing_employee'] ?? $request->processing_employee,
                'universal_waste_employee' => $wasteEmpVal,
                'intake_employee' => $wasteEmpVal,
                'photos_paths' => $photosPaths,
                'status' => $item->status,
                'notes' => $validated['notes'] ?? '',
            ]);

            app(PalletCompletionService::class)->syncForPallet($previousPalletNumber);
            app(PalletCompletionService::class)->syncForPallet($sanitizedPalletNumber);

            return response()->json([
                'success' => true,
                'message' => 'Waste item updated successfully!',
                'item' => $item->fresh()
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update status inline
     */
    public function updateStatus(Request $request, $itemId)
    {
        try {
            $item = UniversalWasteItem::findOrFail($itemId);
            $newStatus = $request->get('status');

            $item->update(['status' => $newStatus]);

            // Update inventory records with same barcode
            Inventory::where('barcode', $item->barcode)->update(['status' => $newStatus]);

            return response()->json([
                'success' => true,
                'message' => "Status updated to {$newStatus}!",
                'item' => $item
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update multiple item statuses
     */
    public function bulkUpdateStatus(Request $request)
    {
        try {
            $validated = $request->validate([
                'ids' => 'required|array|min:1',
                'ids.*' => 'integer|exists:universal_waste_items,id',
                'status' => 'required|string|max:100',
            ]);

            $items = UniversalWasteItem::whereIn('id', $validated['ids'])->get();
            $itemIds = $items->pluck('id');
            $barcodes = $items->pluck('barcode')->filter()->unique()->values();

            UniversalWasteItem::whereIn('id', $itemIds)->update(['status' => $validated['status']]);

            if ($barcodes->isNotEmpty()) {
                Inventory::whereIn('barcode', $barcodes)->update(['status' => $validated['status']]);
            }

            return response()->json([
                'success' => true,
                'message' => "{$items->count()} item(s) updated to {$validated['status']}!",
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update quantity inline
     */
    public function updateQuantity(Request $request, $itemId)
    {
        try {
            $quantity = $request->get('quantity');

            if (is_numeric($quantity) && $quantity >= 0) {
                $item = UniversalWasteItem::findOrFail($itemId);
                $updateData = ['quantity' => $quantity];
                if ((int)$item->scrap_quantity === (int)$item->quantity || empty($item->scrap_quantity)) {
                    $updateData['scrap_quantity'] = $quantity;
                }
                $item->update($updateData);
                return response()->json(['success' => true, 'message' => 'Quantity updated']);
            }

            return response()->json(['success' => false, 'message' => 'Invalid quantity'], 400);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Delete photo
     */
    public function deletePhoto(Request $request, $itemId)
    {
        try {
            $item = UniversalWasteItem::findOrFail($itemId);
            $photoPath = $request->get('photo_path');

            $photos = $item->photos_paths ?? [];

            if (($key = array_search($photoPath, $photos)) !== false) {
                unset($photos[$key]);

                if (!str_starts_with((string)$photoPath, 'data:') && Storage::disk('public')->exists($photoPath)) {
                    Storage::disk('public')->delete($photoPath);
                }

                $updatedPhotos = array_values($photos);
                $item->update(['photos_paths' => $updatedPhotos]);

                return response()->json([
                    'success' => true,
                    'message' => 'Photo deleted successfully',
                    'photos' => $updatedPhotos
                ]);
            }

            return response()->json(['success' => false, 'message' => 'Photo not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Delete item
     */
    public function delete(Request $request, $itemId)
    {
        try {
            $item = UniversalWasteItem::findOrFail($itemId);

            $item->delete();

            return response()->json([
                'success' => true,
                'message' => 'Item removed from Universal Waste.'
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to delete item: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Delete multiple items
     */
    public function bulkDelete(Request $request)
    {
        try {
            $validated = $request->validate([
                'ids' => 'required|array|min:1',
                'ids.*' => 'integer|exists:universal_waste_items,id',
            ]);

            $items = UniversalWasteItem::whereIn('id', $validated['ids'])->get();

            foreach ($items as $item) {
                $item->delete();
            }

            return response()->json([
                'success' => true,
                'message' => "{$items->count()} item(s) removed from Universal Waste.",
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to delete selected items: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Prepare item data for inventory modal
     */
    public function prepareToInventory($itemId)
    {
        try {
            $item = UniversalWasteItem::findOrFail($itemId);

            // Calculate net weight and quantity
            $normalized = ItemReuseAdjustmentService::normalize($item->toArray());
            $netWeight = $normalized['net_weight'];
            $netQuantity = $normalized['net_quantity'];

            // Get category hierarchy from categories table
            $categoryHierarchy = [
                'category' => $item->category,
                'sub_category' => $item->sub_category,
                'sub_sub_category' => $item->sub_sub_category,
                'category_id' => $item->category_id,
                'sub_category_id' => $item->sub_category_id,
                'sub_sub_category_id' => $item->sub_sub_category_id,
            ];

            // Fetch from categories table if IDs are stored
            if ($item->category_id) {
                $category = \App\Store\Models\Category::find($item->category_id);
                if ($category) {
                    $hierarchy = $category->getHierarchy();
                    $categoryHierarchy = array_merge($categoryHierarchy, $hierarchy);
                }
            }

            $inventoryData = [
                'item_id' => $item->id,
                'technician' => '',
                'customer_phone' => '',
                'customer_email' => '',
                'device_type' => trim(($item->brand ?? '') . ' ' . ($item->model ?? '')),
                'category' => $categoryHierarchy['category'],
                'sub_category' => $categoryHierarchy['sub_category'] ?? '',
                'sub_sub_category' => $categoryHierarchy['sub_sub_category'] ?? '',
                'category_id' => $categoryHierarchy['category_id'] ?? null,
                'sub_category_id' => $categoryHierarchy['sub_category_id'] ?? null,
                'sub_sub_category_id' => $categoryHierarchy['sub_sub_category_id'] ?? null,
                'brand_category' => '',
                'price' => $item->estimated_value,
                'quantity' => $netQuantity,
                'reuse_quantity' => $item->reuse_quantity ?? 0,
                'scrap_quantity' => $item->scrap_quantity ?? 0,
                'lot_info' => '',
                'serial_number' => $item->serial_number,
                'status' => 'Pending',
                'pallet_info' => $item->pallet_number,
                'device_specs' => '',
                'notes' => ($item->notes ?? ''),
                'operating_system' => '',
                'put_away_location' => $item->item_placement ?? '',
                'net_weight' => $netWeight,
                'net_quantity' => $netQuantity,
            ];

            return response()->json(['success' => true, 'item' => $item, 'inventoryData' => $inventoryData]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Save item to inventory
     */
    public function saveToInventory($itemId, Request $request)
    {
        try {
            $item = UniversalWasteItem::findOrFail($itemId);

            $validated = $request->validate([
                'technician' => 'nullable|string',
                'customer_phone' => 'nullable|string',
                'customer_email' => 'nullable|string',
                'device_type' => 'nullable|string',
                'category' => 'required|string',
                'brand_category' => 'nullable|string',
                'price' => 'required|numeric|min:0',
                'quantity' => 'required|integer|min:1',
                'lot_info' => 'nullable|string',
                'serial_number' => 'nullable|string',
                'status' => 'required|string',
                'pallet_info' => 'nullable|string',
                'device_specs' => 'nullable|string',
                'operating_system' => 'nullable|string',
                'put_away_location' => 'nullable|string',
                'notes' => 'nullable|string',
                'reuse_quantity' => 'nullable|integer|min:0',
                'transferred_qty' => 'nullable|integer|min:0',
                'photos.*' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
                'barcode' => 'nullable|string',
            ]);

            // Handle photo uploads
            $repairPhotosPaths = [];
            if ($request->hasFile('repair_photos')) {
                foreach ($request->file('repair_photos') as $photo) {
                    if ($photo && $photo->isValid()) {
                        try {
                            // Store directly in public/repair folder
                            $filename = time() . '_' . uniqid() . '.' . $photo->getClientOriginalExtension();
                            $photo->move(public_path('repair'), $filename);
                            $repairPhotosPaths[] = 'repair/' . $filename;
                        } catch (\Exception $e) {
                            \Log::warning('Failed to upload repair photo: ' . $e->getMessage());
                        }
                    }
                }
            }

            $transferredQty = (int) $request->input('transferred_qty', $request->input('quantity', 0));
            $normalized = ItemReuseAdjustmentService::normalize($item->toArray());

            if ($transferredQty > $normalized['net_quantity']) {
                return response()->json([
                    'success' => false,
                    'message' => "Only {$normalized['net_quantity']} item(s) are available after reuse, scrap, and prior transfers.",
                ], 422);
            }

            // Create inventory record
            Inventory::create([
                'barcode' => $request->input('barcode') ?? $item->barcode,
                'name' => $item->name,
                'brand' => $item->brand,
                'model' => $item->model,
                'weight' => $normalized['net_weight'] ?? 0,
                'intake_type' => 'Universal Waste',
                'photos_paths' => $item->photos_paths ?? [],
                'repair_photos' => $repairPhotosPaths,
                'condition_status' => $item->condition,
                'pallet_number' => $item->pallet_number,
                'estimated_value' => $item->estimated_value,
                'technician' => $validated['technician'] ?? '',
                'customer_phone' => $validated['customer_phone'] ?? '',
                'customer_email' => $validated['customer_email'] ?? '',
                'device_type' => $validated['device_type'] ?? '',
                'category' => $validated['category'],
                'sub_category' => $request->input('sub_category', $item->sub_category),
                'sub_sub_category' => $request->input('sub_sub_category', $item->sub_sub_category),
                'category_id' => $request->input('category_id', $item->category_id),
                'sub_category_id' => $request->input('sub_category_id', $item->sub_category_id),
                'sub_sub_category_id' => $request->input('sub_sub_category_id', $item->sub_sub_category_id),
                'brand_category' => $validated['brand_category'] ?? '',
                'price' => $validated['price'] ?? $item->estimated_value,
                'quantity' => $transferredQty,
                'lot_info' => $validated['lot_info'] ?? '',
                'serial_number' => $validated['serial_number'] ?? $item->serial_number,
                'status' => $validated['status'] ?? 'Pending',
                'pallet_info' => $validated['pallet_info'] ?? '',
                'device_specs' => $validated['device_specs'] ?? '',
                'operating_system' => $validated['operating_system'] ?? '',
                'notes' => ($validated['notes'] ?? $item->notes),
                'put_away_location' => $validated['put_away_location'] ?? '',
                'reuse_quantity' => $validated['reuse_quantity'] ?? 0,
            ]);

            $postTransfer = ItemReuseAdjustmentService::normalize(array_merge(
                $item->toArray(),
                ['transferred_quantity' => (int) ($item->transferred_quantity ?? 0) + $transferredQty]
            ));

            $item->forceFill([
                'transferred_quantity' => $postTransfer['transferred_quantity'],
                'status' => $postTransfer['net_quantity'] <= 0 ? 'Completed' : $item->status,
            ])->save();

            app(PalletCompletionService::class)->syncForPallet($item->pallet_number);

            return response()->json([
                'success' => true,
                'message' => "Item #{$item->barcode} successfully added to inventory!",
                'item' => $item->fresh()
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Export to CSV
     */
    public function exportCsv(Request $request)
    {
        $search = $request->get('search', '');
        $statusFilter = $request->get('statusFilter', '');
        $palletFilter = $request->get('palletFilter', '');
        $categoryFilter = $request->get('categoryFilter', '');

        $query = UniversalWasteItem::query();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('barcode', 'like', '%' . $search . '%');
            });
        }

        if (!empty($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        if (!empty($palletFilter)) {
            $query->where('pallet_number', $palletFilter);
        }

        if (!empty($categoryFilter)) {
            $query->where('category', $categoryFilter);
        }

        $items = $query->get();

        $fileName = 'Universal_Waste_Export_' . now()->format('Y-m-d') . '.csv';
        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
        ];

        $columns = ['Barcode', 'Name', 'Category', 'Quantity', 'Status', 'Weight', 'Value', 'Pallet', 'Received At'];

        $callback = function () use ($items, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($items as $item) {
                fputcsv($file, [
                    $item->barcode,
                    $item->name,
                    $item->category,
                    $item->quantity,
                    $item->status,
                    $item->weight,
                    $item->estimated_value,
                    $item->pallet_number,
                    $item->created_at ? $item->created_at->format('M d, Y H:i') : 'N/A'
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
