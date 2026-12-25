<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataDestructionItem;
use App\Models\Pallet;
use App\Models\Inventory;
use App\Services\ItemReuseAdjustmentService;
use App\Services\PalletCompletionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Picqer\Barcode\BarcodeGeneratorPNG;

class DataDestructionEntriesController extends Controller
{
    /**
     * Display all Data Destruction Items with filtering and pagination
     */
    public function index()
    {
        $pallets_list = Pallet::orderBy('barcode_number', 'desc')->limit(100)->get();
        $employees = \App\Models\Employee::where('is_resigned', 0)->orderBy('name')->get();
        if ($employees->isEmpty()) {
            $employees = \App\Models\User::orderBy('name')->get();
        }
        return view('admin.intake.data-destruction.index', compact('pallets_list', 'employees'));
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

        $query = DataDestructionItem::with(['pallet.client']);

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
        $statusCounts = DataDestructionItem::selectRaw('status, count(*) as count')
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
     * Display single item in view page
     */
    public function show($id)
    {
        try {
            $item = DataDestructionItem::findOrFail($id);
            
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
                    $palletIntakeEmp = $pallet->intake_employee ?? $pallet->data_destruction_employee ?? null;
                    if (empty($item->data_destruction_employee) && empty($item->intake_employee) && !empty($palletIntakeEmp)) {
                        $item->data_destruction_employee = $palletIntakeEmp;
                        $item->intake_employee = $palletIntakeEmp;
                    }
                }
            }

            return view('admin.intake.data-destruction.show', compact('item'));
        } catch (\Exception $e) {
            return redirect()->route('admin.data-destruction-entries.index')->with('error', 'Item not found');
        }
    }

    /**
     * Display edit form page
     */
    public function editPage($id)
    {
        try {
            $item = DataDestructionItem::findOrFail($id);
            if ($item->status === 'Completed') {
                return redirect()->route('admin.data-destruction-entries.show', ['id' => $item->id])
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
                    $palletIntakeEmp = $pallet->intake_employee ?? $pallet->data_destruction_employee ?? null;
                    if (empty($item->data_destruction_employee) && empty($item->intake_employee) && !empty($palletIntakeEmp)) {
                        $item->data_destruction_employee = $palletIntakeEmp;
                        $item->intake_employee = $palletIntakeEmp;
                    }
                }
            }

            return view('admin.intake.data-destruction.edit', compact('item', 'categories', 'subCategories', 'pallets', 'employees'));
        } catch (\Exception $e) {
            return redirect()->route('admin.data-destruction-entries.index')->with('error', 'Item not found');
        }
    }

    /**
     * Show item details modal
     */
    public function showItemDetails($itemId)
    {
        try {
            $item = DataDestructionItem::findOrFail($itemId);
            if (!empty($item->pallet_number)) {
                $pallet = Pallet::where('barcode_number', $item->pallet_number)->first();
                if ($pallet) {
                    if (empty($item->receiving_employee) && !empty($pallet->receiving_employee)) {
                        $item->receiving_employee = $pallet->receiving_employee;
                    }
                    if (empty($item->processing_employee) && !empty($pallet->processing_employee)) {
                        $item->processing_employee = $pallet->processing_employee;
                    }
                    $palletIntakeEmp = $pallet->intake_employee ?? $pallet->data_destruction_employee ?? null;
                    if (empty($item->data_destruction_employee) && empty($item->intake_employee) && !empty($palletIntakeEmp)) {
                        $item->data_destruction_employee = $palletIntakeEmp;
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
            $item = DataDestructionItem::findOrFail($itemId);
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
                    $palletIntakeEmp = $pallet->intake_employee ?? $pallet->data_destruction_employee ?? null;
                    if (empty($item->data_destruction_employee) && empty($item->intake_employee) && !empty($palletIntakeEmp)) {
                        $item->data_destruction_employee = $palletIntakeEmp;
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
            $item = DataDestructionItem::findOrFail($itemId);
            if ($item->status === 'Completed') {
                $msg = 'Completed entries cannot be edited. Change status to In Progress first.';
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 403);
                }
                return redirect()->route('admin.data-destruction-entries.show', ['id' => $item->id])->with('error', $msg);
            }
            $previousPalletNumber = $item->pallet_number;

            $validated = $request->validate([
                'items' => 'nullable|array',
                'items.*.name' => 'nullable|string',
                'items.*.brand' => 'nullable|string',
                'items.*.model' => 'nullable|string',
                'items.*.serial_number' => 'nullable|string',
                'items.*.previous_asset_tag' => 'nullable|string',
                'items.*.manufacture_serial' => 'nullable|string',
                'name' => 'nullable|string',
                'brand' => 'nullable|string',
                'model' => 'nullable|string',
                'serial_number' => 'nullable|string',
                'previous_asset_tag' => 'nullable|string',
                'manufacture_serial' => 'nullable|string',
                'category_id' => 'nullable|integer',
                'sub_category_id' => 'nullable|integer',
                'sub_sub_category_id' => 'nullable|integer',
                'condition' => 'nullable|string',
                'total_value' => 'nullable|numeric|min:0',
                'weight' => 'nullable|numeric|min:0',
                'scrap_weight' => 'nullable|numeric|min:0',
                'reuse_weight' => 'nullable|numeric|min:0',
                'quantity' => 'nullable|integer|min:0',
                'scrap_quantity' => 'nullable|integer|min:0',
                'reuse_quantity' => 'nullable|integer|min:0',
                'item_placement' => 'nullable|string',
                'pallet_number' => 'nullable|string',
                'receiving_employee' => 'nullable|string|max:255',
                'intake_employee' => 'nullable|string|max:255',
                'universal_waste_employee' => 'nullable|string|max:255',
                'data_destruction_employee' => 'nullable|string|max:255',
                'nist_data_processing_employee' => 'nullable|string|max:255',
                'notes' => 'nullable|string',
                'photos' => 'nullable|array',
                'photos.*' => 'nullable|file|max:524288',
                'removed_photos' => 'nullable|array',
                'removed_photos.*' => 'nullable|string',
            ]);

            // Convert array-based items back to comma-separated strings
            // Handle both array-based items (from edit page form) and top-level fields (from modal)
            if (!empty($validated['items'])) {
                $names = collect($validated['items'])->pluck('name')->filter()->map('trim')->toArray();
                $brands = collect($validated['items'])->pluck('brand')->filter()->map('trim')->toArray();
                $models = collect($validated['items'])->pluck('model')->filter()->map('trim')->toArray();
                $serials = collect($validated['items'])->pluck('serial_number')->filter()->map('trim')->toArray();
                $prevAssetTags = collect($validated['items'])->pluck('previous_asset_tag')->filter()->map('trim')->toArray();
                $mfgSerials = collect($validated['items'])->pluck('manufacture_serial')->filter()->map('trim')->toArray();
            } else {
                // Modal form submission - top-level fields (already comma-separated)
                $names = [$validated['name'] ?? ''];
                $brands = [$validated['brand'] ?? ''];
                $models = [$validated['model'] ?? ''];
                $serials = [$validated['serial_number'] ?? ''];
                $prevAssetTags = [$validated['previous_asset_tag'] ?? ''];
                $mfgSerials = [$validated['manufacture_serial'] ?? ''];
            }

            $sanitizedPalletNumber = trim((string) ($validated['pallet_number'] ?? ''));
            if (in_array(strtolower($sanitizedPalletNumber), ['', 'undefined', 'null'], true)) {
                $sanitizedPalletNumber = $item->pallet_number;
            }

            $newPhotos = [];
            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $photo) {
                    if ($photo && $photo->isValid()) {
                        $newPhotos[] = \App\Support\ThumbnailHelper::storeUploadedPhoto($photo, 'data_destruction_files');
                    }
                }
            }
            $existingPhotos = is_array($item->photos_paths) ? $item->photos_paths : [];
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
                $existingPhotos = array_values(array_filter($existingPhotos, fn($p) => !in_array($p, $removedPhotos, true)));
            }
            $updatedPhotos = array_values(array_merge($existingPhotos, $newPhotos));

            $ddNetQty = max(
                0,
                (int) ($validated['quantity'] ?? $item->quantity ?? 0)
                - (int) ($validated['reuse_quantity'] ?? 0)
                - (int) ($validated['scrap_quantity'] ?? 0)
                - (int) ($item->transferred_quantity ?? 0)
            );

            $item->update([
                'name' => implode(', ', $names),
                'brand' => implode(', ', $brands),
                'model' => implode(', ', $models),
                'serial_number' => implode(', ', $serials),
                'previous_asset_tag' => implode(', ', $prevAssetTags),
                'manufacture_serial' => implode(', ', $mfgSerials),
                'category_id' => $validated['category_id'] ?? null,
                'sub_category_id' => $validated['sub_category_id'] ?? null,
                'sub_sub_category_id' => $validated['sub_sub_category_id'] ?? null,
                'condition' => $validated['condition'] ?? $item->condition,
                'estimated_value' => $validated['total_value'] ?? 0,
                'weight' => $validated['weight'] ?? 0,
                'scrap_weight' => $validated['scrap_weight'] ?? 0,
                'reuse_weight' => $validated['reuse_weight'] ?? 0,
                'quantity' => $validated['quantity'] ?? $item->quantity,
                'scrap_quantity' => $validated['scrap_quantity'] ?? 0,
                'reuse_quantity' => $validated['reuse_quantity'] ?? 0,
                'item_placement' => $validated['item_placement'] ?? '',
                'pallet_number' => $sanitizedPalletNumber,
                'receiving_employee' => $validated['receiving_employee'] ?? $item->receiving_employee,
                'intake_employee' => $validated['intake_employee'] ?? $item->intake_employee,
                'universal_waste_employee' => $validated['universal_waste_employee'] ?? $item->universal_waste_employee,
                'data_destruction_employee' => $request->has('data_destruction_employee')
                    ? ($validated['data_destruction_employee'] ?? null)
                    : ($validated['universal_waste_employee'] ?? $item->data_destruction_employee),
                'nist_data_processing_employee' => $validated['nist_data_processing_employee'] ?? $item->nist_data_processing_employee,
                'status' => $ddNetQty <= 0 ? 'Completed' : $item->status,
                'notes' => $validated['notes'] ?? '',
                'photos_paths' => $updatedPhotos,
            ]);
            
            $item->refresh();

            app(PalletCompletionService::class)->syncForPallet($previousPalletNumber);
            app(PalletCompletionService::class)->syncForPallet($sanitizedPalletNumber);

            // Check if it's an AJAX request
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Data Destruction item updated successfully!',
                    'redirect' => route('admin.data-destruction-entries.show', ['id' => $item->id])
                ]);
            }

            // For regular form submission, redirect to view page
            return redirect()->route('admin.data-destruction-entries.show', ['id' => $item->id])
                ->with('success', 'Data Destruction item updated successfully!');
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Update status inline
     */
    public function updateStatus(Request $request, $itemId)
    {
        try {
            $item = DataDestructionItem::findOrFail($itemId);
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
                'ids.*' => 'integer|exists:data_destruction_items,id',
                'status' => 'required|string|max:100',
            ]);

            $items = DataDestructionItem::whereIn('id', $validated['ids'])->get();
            $itemIds = $items->pluck('id');
            $barcodes = $items->pluck('barcode')->filter()->unique()->values();

            DataDestructionItem::whereIn('id', $itemIds)->update(['status' => $validated['status']]);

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
            $item = DataDestructionItem::findOrFail($itemId);
            $quantity = $request->get('quantity');

            if (is_numeric($quantity) && $quantity >= 0) {
                $updateData = ['quantity' => $quantity];
                
                // Calculate net quantity: quantity - reuse - scrap - transferred
                $netQuantity = (int)$quantity - ((int)($item->reuse_quantity ?? 0) + (int)($item->scrap_quantity ?? 0) + (int)($item->transferred_quantity ?? 0));
                
                // If net quantity becomes zero or less, update status to Completed
                if ($netQuantity <= 0) {
                    $updateData['status'] = 'Completed';
                    \Log::info('UpdateQuantity: Setting status to Completed', [
                        'item_id' => $itemId,
                        'quantity' => $quantity,
                        'reuse' => $item->reuse_quantity,
                        'scrap' => $item->scrap_quantity,
                        'transferred' => $item->transferred_quantity,
                        'net_quantity' => $netQuantity,
                    ]);
                }
                
                DataDestructionItem::where('id', $itemId)->update($updateData);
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
            $item = DataDestructionItem::findOrFail($itemId);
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
            $item = DataDestructionItem::findOrFail($itemId);

            if (!empty($item->photos_paths) && is_array($item->photos_paths)) {
                foreach ($item->photos_paths as $path) {
                    if (!str_starts_with($path, 'data:')) {
                        $fullPath = public_path($path);
                        if (file_exists($fullPath)) {
                            @unlink($fullPath);
                        }
                        if (Storage::disk('public')->exists($path)) {
                            Storage::disk('public')->delete($path);
                        }
                    }
                }
            }

            $item->delete();

            return response()->json([
                'success' => true,
                'message' => 'Item removed from Data Destruction.'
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
                'ids.*' => 'integer|exists:data_destruction_items,id',
            ]);

            $items = DataDestructionItem::whereIn('id', $validated['ids'])->get();

            foreach ($items as $item) {
                if (!empty($item->photos_paths) && is_array($item->photos_paths)) {
                    foreach ($item->photos_paths as $path) {
                        if (!str_starts_with($path, 'data:')) {
                            $fullPath = public_path($path);
                            if (file_exists($fullPath)) {
                                @unlink($fullPath);
                            }
                            if (Storage::disk('public')->exists($path)) {
                                Storage::disk('public')->delete($path);
                            }
                        }
                    }
                }

                $item->delete();
            }

            return response()->json([
                'success' => true,
                'message' => "{$items->count()} item(s) removed from Data Destruction.",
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
            $item = DataDestructionItem::findOrFail($itemId);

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
            $item = DataDestructionItem::findOrFail($itemId);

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
                'intake_type' => 'Data Destruction',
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

        $query = DataDestructionItem::query();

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

        $fileName = 'Data_Destruction_Export_' . now()->format('Y-m-d') . '.csv';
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
