<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Employee;
use App\Models\ShipmentIntake;
use App\Models\UniversalWasteItem;
use App\Models\User;
use Illuminate\Http\Request;
use Picqer\Barcode\BarcodeGeneratorPNG;

class ShipmentIntakeController extends Controller
{
    // ----------------------------------------------------------------
    //  HELPER: photo → base64
    // ----------------------------------------------------------------
    private function convertPhotoToBase64(\Illuminate\Http\UploadedFile $photo): string
    {
        $realPath = $photo->getRealPath();
        $mimeType = $photo->getMimeType() ?: $photo->getClientMimeType() ?: 'image/jpeg';

        try {
            if (function_exists('imagecreatefromstring') && str_starts_with($mimeType, 'image/')) {
                $rawContent = file_get_contents($realPath);
                $img        = @imagecreatefromstring($rawContent);
                if ($img !== false) {
                    $w = imagesx($img); $h = imagesy($img); $max = 1600;
                    if ($w > $max || $h > $max) {
                        if ($w >= $h) { $nw = $max; $nh = (int) round(($h / $w) * $max); }
                        else          { $nh = $max; $nw = (int) round(($w / $h) * $max); }
                        $r = imagecreatetruecolor($nw, $nh);
                        imagealphablending($r, false); imagesavealpha($r, true);
                        imagecopyresampled($r, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                        imagedestroy($img); $img = $r;
                    }
                    ob_start();
                    if ($mimeType === 'image/png') imagepng($img, null, 6);
                    elseif ($mimeType === 'image/webp') imagewebp($img, null, 80);
                    else { imagejpeg($img, null, 82); $mimeType = 'image/jpeg'; }
                    $data = ob_get_clean(); imagedestroy($img);
                    if (!empty($data)) return 'data:' . $mimeType . ';base64,' . base64_encode($data);
                }
            }
        } catch (\Throwable) {}

        return 'data:' . $mimeType . ';base64,' . base64_encode(file_get_contents($realPath));
    }

    private function savePhotos(array $photos): array
    {
        $paths = [];
        foreach ($photos as $photo) {
            if ($photo instanceof \Illuminate\Http\UploadedFile && $photo->isValid()) {
                try { $paths[] = $this->convertPhotoToBase64($photo); } catch (\Throwable) {}
            }
        }
        return array_values(array_unique($paths));
    }

    // ----------------------------------------------------------------
    //  INDEX – form page
    // ----------------------------------------------------------------
    public function index()
    {
        $clients       = Client::orderBy('name')->get();
        $employees     = Employee::where('is_resigned', 0)->orderBy('name')->get();
        if ($employees->isEmpty()) {
            $employees = User::orderBy('name')->get();
        }
        $marketingRefs = ['No reference', 'Facebook', 'Google', 'Referral', 'Trade Show'];

        // Only completed universal waste entries that have a pallet_number (barcode)
        $uwEntries = UniversalWasteItem::where('status', 'Completed')
            ->whereNotNull('pallet_number')
            ->with(['pallet.client'])
            ->orderBy('pallet_number')
            ->limit(100)
            ->get();

        return view('admin.intake.shipment-intake', compact('clients', 'employees', 'marketingRefs', 'uwEntries'));
    }

    // ----------------------------------------------------------------
    //  AJAX – get barcode
    // ----------------------------------------------------------------
    public function getBarcode()
    {
        try {
            $number    = 'SHP-' . mt_rand(1000000000, 9999999999);
            $generator = new BarcodeGeneratorPNG();
            $barcodeData = $generator->getBarcode($number, $generator::TYPE_CODE_128, 2, 30);
            return response()->json(['success' => true, 'number' => $number,
                'base64' => 'data:image/png;base64,' . base64_encode($barcodeData)]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    // ----------------------------------------------------------------
    //  AJAX – get job number
    // ----------------------------------------------------------------
    public function getJobNumber()
    {
        try {
            do { $jobNo = (string) mt_rand(100000, 999999); }
            while (ShipmentIntake::where('job_no', $jobNo)->exists());
            return response()->json(['success' => true, 'job_no' => $jobNo]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    // ----------------------------------------------------------------
    //  AJAX – clients list
    // ----------------------------------------------------------------
    public function getClientsList()
    {
        $clients = Client::orderBy('name')->get(['id', 'name', 'company', 'email']);
        return response()->json(['success' => true, 'clients' => $clients]);
    }

    // ----------------------------------------------------------------
    //  AJAX – create client
    // ----------------------------------------------------------------
    public function createClient(Request $request)
    {
        try {
            $v = $request->validate([
                'clientName'    => 'required|string|min:2',
                'clientEmail'   => 'nullable|email',
                'clientPhone'   => 'nullable|string',
                'clientCompany' => 'nullable|string',
                'clientAddress' => 'nullable|string',
            ]);
            $client = Client::create([
                'name'    => $v['clientName'],
                'email'   => $v['clientEmail'],
                'phone'   => $v['clientPhone'],
                'company' => $v['clientCompany'],
                'address' => $v['clientAddress'],
            ]);
            return response()->json(['success' => true, 'client' => $client]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    // ----------------------------------------------------------------
    //  AJAX – get UW entry details (barcode image + client info)
    // ----------------------------------------------------------------
    public function getUwEntryDetails(Request $request)
    {
        try {
            $id   = $request->input('id');
            $item = UniversalWasteItem::with(['pallet.client'])->where('status', 'Completed')->findOrFail($id);
            $generator = new BarcodeGeneratorPNG();
            $barcodeNum = $item->pallet_number;
            $barcodeData = $generator->getBarcode($barcodeNum, $generator::TYPE_CODE_128, 2, 30);
            return response()->json([
                'success' => true,
                'item'    => [
                    'id'            => $item->id,
                    'pallet_number' => $barcodeNum,
                    'name'          => $item->name,
                    'brand'         => $item->brand,
                    'model'         => $item->model,
                    'serial_number' => $item->serial_number,
                    'category'      => $item->category,
                    'quantity'      => $item->quantity,
                    'weight'        => $item->weight,
                    'notes'         => $item->notes,
                    'item_placement'=> $item->item_placement,
                    'receiving_employee' => $item->receiving_employee,
                    'photos'        => array_values(array_filter((array) ($item->photos_paths ?? []))),
                    'client_id'     => $item->pallet?->client_id,
                    'client_name'   => $item->pallet?->client?->name,
                    'client_company'=> $item->pallet?->client?->company,
                    'client_email'  => $item->pallet?->client?->email,
                    'client_phone'  => $item->pallet?->client?->phone,
                ],
                'barcode_base64' => 'data:image/png;base64,' . base64_encode($barcodeData),
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    // ----------------------------------------------------------------
    //  SAVE – create a shipment intake
    // ----------------------------------------------------------------
    public function save(Request $request)
    {
        try {
            $v = $request->validate([
                'intake_date'              => 'nullable|date',
                'client_id'                => 'required|exists:clients,id',
                'job_no'                   => 'nullable|string',
                'items'                    => 'nullable|array',
                'items.*.barcode_number'   => 'nullable|string',
                'items.*.pallet_number'    => 'nullable|string',
                'items.*.serial_number'    => 'nullable|string',
                'items.*.universal_waste_item_id' => 'nullable|integer|exists:universal_waste_items,id',
                'items.*.description'      => 'nullable|string',
                'items.*.estimated_count'  => 'nullable|integer|min:0',
                'items.*.gross_weight'     => 'nullable|numeric|min:0',
                'items.*.tare_weight'      => 'nullable|numeric|min:0',
                'items.*.net_weight'       => 'nullable|numeric|min:0',
                'items.*.put_away_location'=> 'required|string',
                'items.*.marketing_reference' => 'nullable|string',
                'items.*.receiving_employee'  => 'nullable|string',
                'items.*.notes'            => 'nullable|string',
                'items.*.photos'           => 'nullable',
                'items.*.photos.*'         => 'nullable',
                'items.*.existing_photos'  => 'nullable',
                'items.*.existing_photos.*' => 'nullable',
            ]);

            $intakeDate = !empty($v['intake_date'])
                ? \Carbon\Carbon::parse($v['intake_date'])->setTimeFrom(now())
                : now();

            // Normalize items: support the multi-item payload and a legacy
            // single-item payload.
            $items = $v['items'] ?? [];
            if (empty($items)) {
                $items = [[
                    'barcode_number'          => $request->input('barcode_number'),
                    'pallet_number'           => $request->input('pallet_number'),
                    'serial_number'           => $request->input('serial_number'),
                    'universal_waste_item_id' => $request->input('universal_waste_item_id'),
                    'description'             => $request->input('description'),
                    'estimated_count'         => $request->input('estimated_count'),
                    'gross_weight'            => $request->input('gross_weight'),
                    'tare_weight'             => $request->input('tare_weight'),
                    'net_weight'              => $request->input('net_weight'),
                    'put_away_location'       => $request->input('put_away_location'),
                    'marketing_reference'     => $request->input('marketing_reference'),
                    'receiving_employee'      => $request->input('receiving_employee'),
                    'notes'                   => $request->input('notes'),
                    'photos'                  => $request->file('main_photos') ?: [],
                ]];
            }

            $created = [];
            foreach ($items as $item) {
                // Existing photos (already base64 data URLs from the linked
                // Universal Waste entry) are carried over as-is.
                $photoPaths = [];
                $existing = $item['existing_photos'] ?? [];
                if (!empty($existing)) {
                    foreach ($existing as $p) {
                        if (is_string($p) && $p !== '') $photoPaths[] = $p;
                    }
                }

                $photos = $item['photos'] ?? [];
                if (!empty($photos)) {
                    $flat = [];
                    array_walk_recursive(is_array($photos) ? $photos : [$photos], function ($x) use (&$flat) {
                        if ($x instanceof \Illuminate\Http\UploadedFile) $flat[] = $x;
                    });
                    $photoPaths = array_merge($photoPaths, $this->savePhotos($flat));
                }
                $photoPaths = array_values(array_unique($photoPaths));

                $created[] = ShipmentIntake::create([
                    'intake_date'             => $intakeDate,
                    'client_id'               => $v['client_id'],
                    'job_no'                  => $v['job_no'] ?? null,
                    'barcode_number'          => $item['barcode_number'] ?? null,
                    'universal_waste_item_id' => $item['universal_waste_item_id'] ?? null,
                    'pallet_number'           => $item['pallet_number'] ?? null,
                    'serial_number'           => $item['serial_number'] ?? null,
                    'description'             => $item['description'] ?? '',
                    'estimated_count'         => $item['estimated_count'] ?? 0,
                    'gross_weight'            => $item['gross_weight'] ?? 0,
                    'tare_weight'             => $item['tare_weight'] ?? 0,
                    'net_weight'              => $item['net_weight'] ?? 0,
                    'put_away_location'       => $item['put_away_location'],
                    'marketing_reference'     => $item['marketing_reference'] ?? 'No reference',
                    'receiving_employee'      => $item['receiving_employee'] ?? null,
                    'notes'                   => $item['notes'] ?? '',
                    'photos_paths'            => $photoPaths,
                    'status'                  => 'Received',
                    'created_at'              => $intakeDate,
                    'updated_at'              => now(),
                ]);
            }

            return response()->json([
                'success'  => true,
                'message'  => count($created) . ' shipment item(s) saved successfully!',
                'shipments'=> $created,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    // ================================================================
    //  DOWNSTREAM VENDOR – listing
    // ================================================================
    public function downstreamIndex()
    {
        $clients = \App\Models\Client::orderBy('name')->get();
        return view('admin.intake.downstream-vendor', compact('clients'));
    }

    /**
     * View page for a single shipment intake.
     */
    public function downstreamShow($id)
    {
        $shipment = ShipmentIntake::with(['client', 'universalWasteItem'])->findOrFail($id);
        return view('admin.intake.downstream-vendor-show', compact('shipment'));
    }

    /**
     * Edit page for a single shipment intake.
     */
    public function downstreamEdit($id)
    {
        $shipment = ShipmentIntake::with(['client', 'universalWasteItem'])->findOrFail($id);
        $clients = Client::orderBy('name')->get();
        $marketingRefs = ['No reference', 'Facebook', 'Google', 'Referral', 'Trade Show'];
        $employees = Employee::where('is_resigned', 0)->orderBy('name')->get();
        if ($employees->isEmpty()) {
            $employees = User::orderBy('name')->get();
        }
        return view('admin.intake.downstream-vendor-edit', compact('shipment', 'clients', 'marketingRefs', 'employees'));
    }

    /**
     * Persist edits to a shipment intake.
     */
    public function downstreamUpdate(Request $request, $id)
    {
        try {
            $shipment = ShipmentIntake::findOrFail($id);

            $v = $request->validate([
                'intake_date'         => 'nullable|date',
                'client_id'           => 'required|exists:clients,id',
                'job_no'              => 'nullable|string',
                'barcode_number'      => 'nullable|string',
                'pallet_number'       => 'nullable|string',
                'serial_number'       => 'nullable|string',
                'description'         => 'nullable|string',
                'estimated_count'     => 'nullable|integer|min:0',
                'gross_weight'        => 'nullable|numeric|min:0',
                'tare_weight'         => 'nullable|numeric|min:0',
                'net_weight'          => 'nullable|numeric|min:0',
                'put_away_location'   => 'required|string',
                'marketing_reference' => 'nullable|string',
                'receiving_employee'  => 'nullable|string',
                'notes'               => 'nullable|string',
                'status'              => 'nullable|string',
                'removed_photos'      => 'nullable',
                'removed_photos.*'    => 'nullable|string',
                'new_photos'          => 'nullable',
                'new_photos.*'        => 'nullable',
            ]);

            $photos = $shipment->photos_paths ?? [];
            if (!is_array($photos)) $photos = [];

            // Remove deleted photos
            $removed = $v['removed_photos'] ?? [];
            if (!empty($removed)) {
                $photos = array_values(array_filter($photos, fn($p) => !in_array($p, $removed, true)));
            }

            // Append new photos
            $newPhotos = $request->file('new_photos') ?: [];
            if (!empty($newPhotos)) {
                $flat = [];
                array_walk_recursive(is_array($newPhotos) ? $newPhotos : [$newPhotos], function ($x) use (&$flat) {
                    if ($x instanceof \Illuminate\Http\UploadedFile) $flat[] = $x;
                });
                $photos = array_merge($photos, $this->savePhotos($flat));
            }
            $photos = array_values(array_unique($photos));

            $shipment->update([
                'intake_date'         => !empty($v['intake_date']) ? \Carbon\Carbon::parse($v['intake_date'])->setTimeFrom(now()) : $shipment->intake_date,
                'client_id'           => $v['client_id'],
                'job_no'              => $v['job_no'] ?? null,
                'barcode_number'      => $v['barcode_number'] ?? null,
                'pallet_number'       => $v['pallet_number'] ?? null,
                'serial_number'       => $v['serial_number'] ?? null,
                'description'         => $v['description'] ?? '',
                'estimated_count'     => $v['estimated_count'] ?? 0,
                'gross_weight'        => $v['gross_weight'] ?? 0,
                'tare_weight'         => $v['tare_weight'] ?? 0,
                'net_weight'          => $v['net_weight'] ?? 0,
                'put_away_location'   => $v['put_away_location'],
                'marketing_reference' => $v['marketing_reference'] ?? 'No reference',
                'receiving_employee'  => $v['receiving_employee'] ?? null,
                'notes'               => $v['notes'] ?? '',
                'photos_paths'        => $photos,
                'status'              => $v['status'] ?? $shipment->status,
                'updated_at'          => now(),
            ]);

            return redirect()->route('admin.downstream-vendor.show', $shipment->id)
                ->with('message', 'Shipment updated successfully!');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function downstreamLoadData(Request $request)
    {
        $search   = $request->get('search', '');
        $status   = $request->get('statusFilter', '');
        $clientId = $request->get('clientFilter', '');
        $page     = $request->get('page', 1);
        $perPage  = 10;

        $query = ShipmentIntake::with('client');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('barcode_number', 'like', "%{$search}%")
                  ->orWhere('pallet_number', 'like', "%{$search}%")
                  ->orWhere('job_no', 'like', "%{$search}%")
                  ->orWhereHas('client', fn($cq) => $cq->where('name', 'like', "%{$search}%")
                                                        ->orWhere('company', 'like', "%{$search}%"));
            });
        }

        if (!empty($status)) {
            $query->where('status', $status);
        }
        if (!empty($clientId)) {
            $query->where('client_id', $clientId);
        }

        $items = $query->latest()->paginate($perPage, ['*'], 'page', $page);

        // Compute a per-barcode sequence number (e.g. #1, #2) across all
        // records that share the same barcode, ordered by creation.
        $seqMap = [];
        $countMap = [];
        $barcodes = $items->pluck('barcode_number')->filter()->unique()->values();
        if ($barcodes->isNotEmpty()) {
            $rows = ShipmentIntake::whereIn('barcode_number', $barcodes->all())
                ->orderBy('id')
                ->get(['id', 'barcode_number']);
            foreach ($rows->groupBy('barcode_number') as $bc => $group) {
                $countMap[$bc] = $group->count();
                $i = 0;
                foreach ($group as $row) { $seqMap[$row->id] = ++$i; }
            }
        }

        $items->getCollection()->transform(function ($item) use ($seqMap, $countMap) {
            $item->client_name   = $item->client?->name    ?? 'N/A';
            $item->company_name  = $item->client?->company ?? 'N/A';
            $item->photos_count  = is_array($item->photos_paths) ? count($item->photos_paths) : 0;
            $item->barcode_seq   = $seqMap[$item->id] ?? 1;
            $item->barcode_count = $countMap[$item->barcode_number] ?? 1;
            return $item;
        });

        return response()->json([
            'items'        => $items->items(),
            'total'        => $items->total(),
            'per_page'     => $items->perPage(),
            'current_page' => $items->currentPage(),
            'last_page'    => $items->lastPage(),
        ]);
    }

    public function downstreamStats()
    {
        return response()->json([
            ['label' => 'Total',     'value' => ShipmentIntake::count(),                       'color' => 'text-blue-600'],
            ['label' => 'Received',  'value' => ShipmentIntake::where('status','Received')->count(), 'color' => 'text-emerald-600'],
            ['label' => 'Processing','value' => ShipmentIntake::where('status','Processing')->count(),'color' => 'text-orange-500'],
            ['label' => 'Completed', 'value' => ShipmentIntake::where('status','Completed')->count(), 'color' => 'text-purple-600'],
            ['label' => 'Total Units','value' => (int) ShipmentIntake::sum('estimated_count'), 'color' => 'text-slate-700'],
        ]);
    }

    public function downstreamDelete($id)
    {
        try {
            ShipmentIntake::findOrFail($id)->delete();
            return response()->json(['success' => true, 'message' => 'Deleted successfully.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function downstreamBulkDelete(Request $request)
    {
        try {
            $ids = $request->input('ids', []);
            ShipmentIntake::whereIn('id', $ids)->delete();
            return response()->json(['success' => true, 'message' => count($ids) . ' records deleted.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function downstreamUpdateStatus(Request $request, $id)
    {
        try {
            $shipment = ShipmentIntake::findOrFail($id);
            $shipment->status = $request->input('status', $shipment->status);
            $shipment->save();
            return response()->json(['success' => true, 'message' => 'Status updated.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function downstreamExportCsv()
    {
        $items = ShipmentIntake::with('client')->latest()->get();
        $csv = "ID,Date,Client,Company,Job #,Barcode,Pallet #,Description,Count,Gross,Tare,Net,Location,Employee,Status\n";
        foreach ($items as $item) {
            $csv .= implode(',', [
                $item->id,
                $item->intake_date?->format('Y-m-d') ?? '',
                '"' . addslashes($item->client?->name    ?? '') . '"',
                '"' . addslashes($item->client?->company ?? '') . '"',
                $item->job_no,
                $item->barcode_number,
                $item->pallet_number,
                '"' . addslashes($item->description ?? '') . '"',
                $item->estimated_count,
                $item->gross_weight,
                $item->tare_weight,
                $item->net_weight,
                '"' . addslashes($item->put_away_location ?? '') . '"',
                '"' . addslashes($item->receiving_employee ?? '') . '"',
                $item->status,
            ]) . "\n";
        }
        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="downstream-vendor-' . date('Y-m-d') . '.csv"',
        ]);
    }
}
