<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ConsignmentItem;
use App\Models\Pallet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ConsignmentController extends Controller
{
    /**
     * Resolve client IDs and non-draft pallet identifiers for the authenticated customer.
     */
    private function resolveCustomerScope(): array
    {
        $user = Auth::user();
        $clientIds = Client::whereRaw('TRIM(LOWER(email)) = ?', [trim(strtolower($user->email))])
            ->orWhere('email', $user->email)
            ->pluck('id')
            ->all();
        $client = Client::whereIn('id', $clientIds)->first();

        if (empty($clientIds)) {
            return [$user, [], null, [], []];
        }

        $pallets = Pallet::whereIn('client_id', $clientIds)
            ->whereNotIn('status', ['Draft', 'draft'])
            ->get(['id', 'barcode_number']);

        $palletIds = $pallets->pluck('id')->filter()->unique()->values()->all();
        $palletNumbers = $pallets->pluck('barcode_number')->filter()->unique()->values()->all();

        return [$user, $clientIds, $client, $palletIds, $palletNumbers];
    }

    /**
     * Build a base query scoped strictly to the authenticated customer's non-draft consignment items.
     */
    private function scopedQuery(array $palletIds, array $palletNumbers): Builder
    {
        return ConsignmentItem::query()
            ->where(function ($q) use ($palletIds, $palletNumbers) {
                if (!empty($palletNumbers)) {
                    $q->whereIn('pallet_number', $palletNumbers);
                }
                if (!empty($palletIds)) {
                    $q->orWhereIn('pallet_id', $palletIds);
                }
            })
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhereNotIn('status', ['Draft', 'draft']);
            });
    }

    /**
     * Display a listing of consignment items for the logged-in customer.
     */
    public function index()
    {
        [$user, $clientIds, $client, $palletIds, $palletNumbers] = $this->resolveCustomerScope();

        if (empty($clientIds) || (empty($palletIds) && empty($palletNumbers))) {
            return view('user.consignment.index', [
                'items' => ConsignmentItem::whereRaw('1 = 0')->paginate(10),
                'client' => $client,
                'stats' => $this->getEmptyStats(),
                'noClientLinked' => empty($clientIds),
                'userEmail' => $user->email,
            ]);
        }

        $items = $this->scopedQuery($palletIds, $palletNumbers)
            ->with('pallet')
            ->latest()
            ->paginate(10);

        $stats = $this->calculateStats($palletIds, $palletNumbers);

        return view('user.consignment.index', [
            'items' => $items,
            'client' => $client,
            'stats' => $stats,
            'noClientLinked' => false,
            'userEmail' => $user->email,
        ]);
    }

    /**
     * Display all details of a specific consignment item belonging to the logged-in customer.
     */
    public function show($id)
    {
        [$user, $clientIds, $client, $palletIds, $palletNumbers] = $this->resolveCustomerScope();

        if (empty($clientIds) || (empty($palletIds) && empty($palletNumbers))) {
            abort(403, 'Unauthorized access or client profile not found.');
        }

        $item = $this->scopedQuery($palletIds, $palletNumbers)
            ->with('pallet')
            ->findOrFail($id);

        return view('user.consignment.show', [
            'item' => $item,
            'client' => $client,
        ]);
    }

    private function getEmptyStats(): array
    {
        return [
            'receivedCount' => 0,
            'processingCount' => 0,
            'completedCount' => 0,
        ];
    }

    private function calculateStats(array $palletIds, array $palletNumbers): array
    {
        if (empty($palletIds) && empty($palletNumbers)) {
            return $this->getEmptyStats();
        }

        $items = $this->scopedQuery($palletIds, $palletNumbers)->get(['status']);

        $receivedCount = 0;
        $processingCount = 0;
        $completedCount = 0;

        foreach ($items as $item) {
            $rawStatus = strtolower(trim($item->status ?? ''));
            if (str_contains($rawStatus, 'complet') || str_contains($rawStatus, 'ready')) {
                $completedCount++;
            } elseif (str_contains($rawStatus, 'progr') || str_contains($rawStatus, 'process')) {
                $processingCount++;
            } else {
                $receivedCount++;
            }
        }

        return [
            'receivedCount' => $receivedCount,
            'processingCount' => $processingCount,
            'completedCount' => $completedCount,
        ];
    }
}
