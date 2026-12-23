<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ItAssetsItem;
use App\Models\Pallet;
use App\Models\Inventory;
use App\Services\ItemReuseAdjustmentService;
use App\Services\PalletCompletionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Picqer\Barcode\BarcodeGeneratorPNG;

class ItAssetsEntriesController extends Controller
{
    /**
     * Display all IT Assets Items with filtering and pagination
     */
    public function index()
    {
        $pallets_list = Pallet::orderBy('barcode_number', 'desc')->limit(100)->get();
        $employees = \App\Models\Employee::where('is_resigned', 0)->orderBy('name')->get();
        if ($employees->isEmpty()) {
            $employees = \App\Models\User::orderBy('name')->get();
        }
        return view('admin.intake.it-assets-entries', compact('pallets_list', 'employees'));
    }

    /**
     * Display single item in view page
     */
    public function show($id)
    {
        try {
            $item = ItAssetsItem::findOrFail($id);
            
            // Populate employee fields from pallet if empty
            if (!empty($item->pallet_number)) {
                $pallet = Pallet::where('barcode_number', $item->pallet_number)->first();
                if ($pallet) {
                    if (empty($item->receiving_employee) && !empty($pallet->receiving_employee)) {
                        $item->receiving_employee = $pallet->receiving_employee;
                    }
                    if (empty($item->processing_employee) && !empty($pallet->processing_employee)) {
                        $item->processing_employee = $pallet->processing_employee;
                    }
                    $palletIntakeEmp = $pallet->intake_employee ?? $pallet->it_assets_employee ?? null;
                    if (empty($item->it_assets_employee) && empty($item->intake_employee) && !empty($palletIntakeEmp)) {
                        $item->it_assets_employee = $palletIntakeEmp;
                        $item->intake_employee = $palletIntakeEmp;
                    }
                }
            }

            return view('admin.intake.it-assets.show', compact('item'));
        } catch (\Exception $e) {
            return redirect()->route('admin.it-assets-entries.index')->with('error', 'Item not found');
        }
    }

    /**
     * Display edit form page
     */
    public function editPage($id)
    {
        try {
            $item = ItAssetsItem::findOrFail($id);
            if ($item->status === 'Completed') {
                return redirect()->route('admin.it-assets-entries.show', ['id' => $item->id])
                    ->with('error', 'Completed entries cannot be edited. Change status to In Progress first.');
            }
            $categories = \App\Store\Models\Category::whereNull('parent_id')->orderBy('name')->get();
            $subCategories = \App\Store\Models\Category::whereNotNull('parent_id')->orderBy('name')->get();
            $pallets = Pallet::orderBy('barcode_number', 'asc')->get();
            $employees = \App\Models\Employee::where('is_resigned', 0)->orderBy('name')->get();
            if ($employees->isEmpty()) {
                $employees = \App\Models\User::orderBy('name')->get();
            }

            // Populate employee fields from pallet if empty
            if (!empty($item->pallet_number)) {
                $pallet = Pallet::where('barcode_number', $item->pallet_number)->first();
                if ($pallet) {
                    if (empty($item->receiving_employee) && !empty($pallet->receiving_employee)) {
                        $item->receiving_employee = $pallet->receiving_employee;
                    }
                    if (empty($item->processing_employee) && !empty($pallet->processing_employee)) {
                        $item->processing_employee = $pallet->processing_employee;
                    }
                    $palletIntakeEmp = $pallet->intake_employee ?? $pallet->it_assets_employee ?? null;
                    if (empty($item->it_assets_employee) && empty($item->intake_employee) && !empty($palletIntakeEmp)) {
                        $item->it_assets_employee = $palletIntakeEmp;
                        $item->intake_employee = $palletIntakeEmp;
                    }
                }
            }

            return view('admin.intake.it-assets.edit', compact('item', 'categories', 'subCategories', 'pallets', 'employees'));
        } catch (\Exception $e) {
            return redirect()->route('admin.it-assets-entries.index')->with('error', 'Item not found');
        }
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

        $query = ItAssetsItem::with(['pallet.client']);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('barcode', 'like', '%' . $search . '%')
                    ->orWhere('serial_number', 'like', '%' . $search . '%')
                    ->orWhere('brand', 'like', '%' . $search . '%')
                    ->orWhere('model', 'like', '%' . $search . '%')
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
        $statusCounts = ItAssetsItem::selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $stats = [
            ['label' => 'Draft', 'value' => $statusCounts['Draft'] ?? 0, 'color' => 'text-slate-500'],
            ['label' => 'Received', 'value' => ($statusCounts['Received'] ?? 0) + ($statusCounts['Recieved'] ?? 0), 'color' => 'text-emerald-600'],
            ['label' => 'In Progress', 'value' => $statusCounts['In Progress'] ?? 0, 'color' => 'text-amber-500'],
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
     * Show item details modal
     */
    public function showItemDetails($itemId)
    {
        try {
            $item = ItAssetsItem::findOrFail($itemId);
            if (!empty($item->pallet_number)) {
                $pallet = Pallet::where('barcode_number', $item->pallet_number)->first();
                if ($pallet) {
                    if (empty($item->receiving_employee) && !empty($pallet->receiving_employee)) {
                        $item->receiving_employee = $pallet->receiving_employee;
                    }
                    if (empty($item->processing_employee) && !empty($pallet->processing_employee)) {
                        $item->processing_employee = $pallet->processing_employee;
                    }
                    $palletIntakeEmp = $pallet->intake_employee ?? $pallet->it_assets_employee ?? null;
                    if (empty($item->it_assets_employee) && empty($item->intake_employee) && !empty($palletIntakeEmp)) {
                        $item->it_assets_employee = $palletIntakeEmp;
                        $item->intake_employee = $palletIntakeEmp;
                    }
                }
            }
            return response()->json(['success' => true, 'item' => $item]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Item not found'], 404);
        }
    }

    /**
     * Load edit modal data
     */
    public function loadEditModal($itemId)
    {
        try {
            $item = ItAssetsItem::findOrFail($itemId);
            if ($item->status === 'Completed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Completed entries cannot be edited. Change status to In Progress first.'
                ], 403);
            }
            if (!empty($item->pallet_number)) {
                $pallet = Pallet::where('barcode_number', $item->pallet_number)->first();
                if ($pallet) {
                    if (empty($item->receiving_employee) && !empty($pallet->receiving_employee)) {
                        $item->receiving_employee = $pallet->receiving_employee;
                    }
                    if (empty($item->processing_employee) && !empty($pallet->processing_employee)) {
                        $item->processing_employee = $pallet->processing_employee;
                    }
                    $palletIntakeEmp = $pallet->intake_employee ?? $pallet->it_assets_employee ?? null;
                    if (empty($item->it_assets_employee) && empty($item->intake_employee) && !empty($palletIntakeEmp)) {
                        $item->it_assets_employee = $palletIntakeEmp;
                        $item->intake_employee = $palletIntakeEmp;
                    }
                }
            }
            $pallets = Pallet::orderBy('barcode_number', 'asc')->get();

            return response()->json([
                'success' => true,
                'item' => $item,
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
            $item = ItAssetsItem::findOrFail($itemId);
            if ($item->status === 'Completed') {
                $msg = 'Completed entries cannot be edited. Change status to In Progress first.';
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 403);
                }
                return redirect()->route('admin.it-assets-entries.show', ['id' => $item->id])->with('error', $msg);
            }
            $previousPalletNumber = $item->pallet_number;

            // Edit page posts per-item arrays (items[i][name], ...): flatten to comma-separated columns
            $itemsInput = $request->input('items');
            if (is_array($itemsInput) && !empty($itemsInput)) {
                $join = fn (string $key) => collect($itemsInput)->pluck($key)->map(fn ($v) => trim((string) $v))->filter()->implode(', ');
                $request->merge([
                    'name' => $join('name'),
                    'brand' => $join('brand'),
                    'model' => $join('model'),
                    'serial_number' => $join('serial_number'),
                    'previous_asset_tag_sn' => $join('previous_asset_tag_sn'),
                    'manufacture_serial_number' => $join('manufacture_serial_number'),
                ]);
                if (collect($itemsInput)->pluck('description')->filter()->isNotEmpty()) {
                    $request->merge(['description' => $join('description')]);
                }
            }

            // Edit page sends category_id only: resolve the category name, else keep the current one
            if (!$request->filled('category')) {
                $categoryName = $request->filled('category_id')
                    ? \App\Store\Models\Category::whereKey($request->input('category_id'))->value('name')
                    : null;
                $request->merge(['category' => $categoryName ?: $item->category]);
            }
            foreach (['sub_category' => 'sub_category_id', 'sub_sub_category' => 'sub_sub_category_id'] as $textKey => $idKey) {
                if (!$request->filled($textKey) && $request->filled($idKey)) {
                    $request->merge([$textKey => \App\Store\Models\Category::whereKey($request->input($idKey))->value('name')]);
                }
            }

            $validated = $request->validate([
                'name' => 'required|string',
                'brand' => 'nullable|string',
                'model' => 'nullable|string',
                'description' => 'nullable|string',
                'serial_number' => 'nullable|string',
                'previous_asset_tag_sn' => 'nullable|string|max:255',
                'manufacture_serial_number' => 'nullable|string|max:255',
                'category' => 'required|string',
                'sub_category' => 'nullable|string|max:255',
                'sub_sub_category' => 'nullable|string|max:255',
                'category_id' => 'nullable|integer',
                'sub_category_id' => 'nullable|integer',
                'sub_sub_category_id' => 'nullable|integer',
                'condition' => 'nullable|string',
                'grade' => 'nullable|string|max:255',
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
                'it_assets_employee' => 'nullable|string|max:255',
                'it_assets_processing_employee' => 'nullable|string|max:255',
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
                $sanitizedPalletNumber = $item->pallet_number;
            }

            // Handle file uploads & removals during update
            $newPhotos = [];
            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $photo) {
                    if ($photo->isValid()) {
                        $newPhotos[] = \App\Support\ThumbnailHelper::storeUploadedPhoto($photo, 'it-assets');
                    }
                }
            }
            $existingPhotos = $item->photos_paths ?? [];
            if (!is_array($existingPhotos)) {
                $existingPhotos = [];
            }

            $removedPhotos = $request->input('removed_photos', []);
            if (is_array($removedPhotos) && !empty($removedPhotos)) {
                foreach ($removedPhotos as $removedPath) {
                    if (is_string($removedPath) && $removedPath !== '' && !str_starts_with($removedPath, 'data:')) {
                        $fullPath = public_path($removedPath);
                        if (file_exists($fullPath)) {
                            @unlink($fullPath);
                        }
                        if (Storage::disk('public')->exists($removedPath)) {
                            Storage::disk('public')->delete($removedPath);
                        }
                    }
                }
                $existingPhotos = array_values(array_filter($existingPhotos, function ($p) use ($removedPhotos) {
                    return !in_array($p, $removedPhotos, true);
                }));
            }

            $updatedPhotos = array_merge($existingPhotos, $newPhotos);

            // Only mark Completed when net available quantity reaches 0; otherwise preserve existing status
            $newStatus = ($normalized['net_quantity'] ?? 0) <= 0 ? 'Completed' : $item->status;

            $empVal = $validated['it_assets_employee'] ?? $request->it_assets_employee ?? $validated['intake_employee'] ?? $request->intake_employee;

            $item->update([
                'name' => $validated['name'],
                'brand' => $validated['brand'] ?? '',
                'model' => $validated['model'] ?? '',
                'description' => $validated['description'] ?? '',
                'serial_number' => $validated['serial_number'] ?? '',
                'previous_asset_tag_sn' => $validated['previous_asset_tag_sn'] ?? '',
                'manufacture_serial_number' => $validated['manufacture_serial_number'] ?? '',
                'category' => $validated['category'],
                'sub_category' => $validated['sub_category'] ?? '',
                'sub_sub_category' => $validated['sub_sub_category'] ?? '',
                'category_id' => $validated['category_id'] ?? null,
                'sub_category_id' => $validated['sub_category_id'] ?? null,
                'sub_sub_category_id' => $validated['sub_sub_category_id'] ?? null,
                'condition' => $validated['condition'] ?? $item->condition,
                'grade' => $validated['grade'] ?? $item->grade,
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
                'it_assets_employee' => $empVal,
                'it_assets_processing_employee' => $validated['it_assets_processing_employee'] ?? $request->it_assets_processing_employee,
                'intake_employee' => $empVal,
                'status' => $newStatus,
                'notes' => $validated['notes'] ?? '',
                'photos_paths' => $updatedPhotos,
            ]);
            
            $item->refresh();

            app(PalletCompletionService::class)->syncForPallet($previousPalletNumber);
            app(PalletCompletionService::class)->syncForPallet($sanitizedPalletNumber);

            if (!$request->expectsJson()) {
                return redirect()->route('admin.it-assets-entries.show', ['id' => $item->id])
                    ->with('success', 'IT Assets item updated successfully!');
            }

            return response()->json([
                'success' => true,
                'message' => 'IT Assets item updated successfully!',
                'item' => $item->fresh()
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if (!$request->expectsJson()) {
                return back()->withErrors($e->errors())->withInput();
            }
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            if (!$request->expectsJson()) {
                return back()->with('error', $e->getMessage())->withInput();
            }
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Update status inline
     */
    public function updateStatus(Request $request, $itemId)
    {
        try {
            $item = ItAssetsItem::findOrFail($itemId);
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
                'ids.*' => 'integer|exists:it_assets_items,id',
                'status' => 'required|string|max:100',
            ]);

            $items = ItAssetsItem::whereIn('id', $validated['ids'])->get();
            $itemIds = $items->pluck('id');
            $barcodes = $items->pluck('barcode')->filter()->unique()->values();

            ItAssetsItem::whereIn('id', $itemIds)->update(['status' => $validated['status']]);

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
            $item = ItAssetsItem::findOrFail($itemId);
            $quantity = $request->get('quantity');

            if (is_numeric($quantity) && $quantity >= 0) {
                $updateData = ['quantity' => $quantity];
                
                $netQuantity = (int)$quantity - ((int)($item->reuse_quantity ?? 0) + (int)($item->scrap_quantity ?? 0) + (int)($item->transferred_quantity ?? 0));
                
                if ($netQuantity <= 0) {
                    $updateData['status'] = 'Completed';
                }
                
                ItAssetsItem::where('id', $itemId)->update($updateData);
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
            $item = ItAssetsItem::findOrFail($itemId);
            $photoPath = $request->get('photo_path');

            $photos = $item->photos_paths ?? [];

            if (($key = array_search($photoPath, $photos)) !== false) {
                unset($photos[$key]);

                if (!str_starts_with($photoPath, 'data:')) {
                    $fullPath = public_path($photoPath);
                    if (file_exists($fullPath)) {
                        @unlink($fullPath);
                    }
                    if (Storage::disk('public')->exists($photoPath)) {
                        Storage::disk('public')->delete($photoPath);
                    }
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
            $item = ItAssetsItem::findOrFail($itemId);

            $item->delete();

            return response()->json([
                'success' => true,
                'message' => 'Item removed from IT Assets.'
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
                'ids.*' => 'integer|exists:it_assets_items,id',
            ]);

            $items = ItAssetsItem::whereIn('id', $validated['ids'])->get();

            foreach ($items as $item) {
                $item->delete();
            }

            return response()->json([
                'success' => true,
                'message' => "{$items->count()} item(s) removed from IT Assets.",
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
            $item = ItAssetsItem::findOrFail($itemId);

            $normalized = ItemReuseAdjustmentService::normalize($item->toArray());
            $netWeight = $normalized['net_weight'];
            $netQuantity = $normalized['net_quantity'];

            $categoryHierarchy = [
                'category' => $item->category,
                'sub_category' => $item->sub_category,
                'sub_sub_category' => $item->sub_sub_category,
                'category_id' => $item->category_id,
                'sub_category_id' => $item->sub_category_id,
                'sub_sub_category_id' => $item->sub_sub_category_id,
            ];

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
            $item = ItAssetsItem::findOrFail($itemId);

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
                'photos.*' => 'nullable|file|max:20480',
                'barcode' => 'nullable|string',
            ]);

            $repairPhotosPaths = [];
            if ($request->hasFile('repair_photos')) {
                foreach ($request->file('repair_photos') as $photo) {
                    if ($photo && $photo->isValid()) {
                        try {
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

            Inventory::create([
                'barcode' => $request->input('barcode') ?? $item->barcode,
                'name' => $item->name,
                'brand' => $item->brand,
                'model' => $item->model,
                'weight' => $normalized['net_weight'] ?? 0,
                'intake_type' => 'IT Assets',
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

        $query = ItAssetsItem::query();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('barcode', 'like', '%' . $search . '%')
                    ->orWhere('serial_number', 'like', '%' . $search . '%')
                    ->orWhere('brand', 'like', '%' . $search . '%')
                    ->orWhere('model', 'like', '%' . $search . '%');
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

        $fileName = 'IT_Assets_Export_' . now()->format('Y-m-d') . '.csv';
        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
        ];

        $columns = ['Barcode', 'Name', 'Category', 'Quantity', 'Status', 'Weight', 'Value', 'Pallet', 'Serial Numbers', 'Received At'];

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
                    $item->serial_number,
                    $item->created_at ? $item->created_at->format('M d, Y H:i') : 'N/A'
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
