<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Pallet;
use App\Models\DataDestructionItem;
use App\Models\ItAssetsItem;
use App\Models\ConsignmentItem;
use App\Models\Client;
use App\Models\RepairEntry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Display the user dashboard.
     */
    public function index()
    {
        $user = Auth::user();
        $clientIds = Client::whereRaw('TRIM(LOWER(email)) = ?', [trim(strtolower($user->email))])
            ->orWhere('email', $user->email)
            ->pluck('id')
            ->all();
        $client = Client::whereIn('id', $clientIds)->first();

        $totalIntakes = 0;
        $totalItAssets = 0;
        $totalConsignment = 0;
        $totalDestruction = 0;
        $totalUniversalWaste = 0;
        $totalRepairs = 0;
        $co2SavedTons = '0.00';
        $recentIntakes = collect();
        $recentDestruction = collect();
        $recentUniversalWaste = collect();

        $palletNumbers = [];

        if (!empty($clientIds)) {
            $totalIntakes = Pallet::whereIn('client_id', $clientIds)
                ->whereNotIn('status', ['Draft', 'draft'])
                ->where(function ($q) {
                    $q->whereIn('status', ['Received', 'Processing', 'Completed'])
                      ->orWhereRaw("LOWER(TRIM(status)) IN ('received', 'processing', 'completed')");
                })
                ->count();
            $palletNumbers = Pallet::whereIn('client_id', $clientIds)
                ->whereNotIn('status', ['Draft', 'draft'])
                ->where(function ($q) {
                    $q->whereIn('status', ['Received', 'Processing', 'Completed'])
                      ->orWhereRaw("LOWER(TRIM(status)) IN ('received', 'processing', 'completed')");
                })
                ->pluck('barcode_number')
                ->filter()
                ->unique()
                ->all();

            if (!empty($palletNumbers)) {
                $itemNotDraftScope = function ($q) {
                    $q->whereNull('status')->orWhereNotIn('status', ['Draft', 'draft']);
                };

                $totalItAssets = ItAssetsItem::whereIn('pallet_number', $palletNumbers)->where($itemNotDraftScope)->count();
                $totalConsignment = ConsignmentItem::whereIn('pallet_number', $palletNumbers)->where($itemNotDraftScope)->count();
                $totalDestruction = DataDestructionItem::whereIn('pallet_number', $palletNumbers)->where($itemNotDraftScope)->count();
                $totalUniversalWaste = DB::table('universal_waste_items')->whereIn('pallet_number', $palletNumbers)->where($itemNotDraftScope)->count();

                $recentDestruction = DataDestructionItem::whereIn('pallet_number', $palletNumbers)
                    ->where($itemNotDraftScope)
                    ->latest()
                    ->limit(4)
                    ->get();

                $recentUniversalWaste = DB::table('universal_waste_items')
                    ->whereIn('pallet_number', $palletNumbers)
                    ->where($itemNotDraftScope)
                    ->latest('id')
                    ->limit(4)
                    ->get();
            }

            // Calculate ESG Carbon Offset metric
            $palletGrossWeight = (float) Pallet::whereIn('client_id', $clientIds)
                ->whereNotIn('status', ['Draft', 'draft'])
                ->where(function ($q) {
                    $q->whereIn('status', ['Received', 'Processing', 'Completed'])
                      ->orWhereRaw("LOWER(TRIM(status)) IN ('received', 'processing', 'completed')");
                })
                ->get()->sum(function ($p) {
                    return max(0, (float)($p->gross_weight ?? 0) - (float)($p->tare_weight ?? 0));
                });
            $destWeight = !empty($palletNumbers) ? (float) DataDestructionItem::whereIn('pallet_number', $palletNumbers)->where($itemNotDraftScope)->sum('weight') : 0.0;
            $uwWeight = !empty($palletNumbers) ? (float) DB::table('universal_waste_items')->whereIn('pallet_number', $palletNumbers)->where($itemNotDraftScope)->sum('weight') : 0.0;
            
            $totalLbs = max($palletGrossWeight, $destWeight + $uwWeight);
            if ($totalLbs <= 0 && ($totalIntakes > 0 || $totalDestruction > 0 || $totalUniversalWaste > 0)) {
                $totalLbs = ($totalIntakes * 250) + ($totalDestruction * 15) + ($totalUniversalWaste * 20);
            }
            $co2SavedTons = number_format(($totalLbs * 1.44) / 2204.62, 2);

            $recentIntakes = Pallet::whereIn('client_id', $clientIds)
                ->whereNotIn('status', ['Draft', 'draft'])
                ->where(function ($q) {
                    $q->whereIn('status', ['Received', 'Processing', 'Completed'])
                      ->orWhereRaw("LOWER(TRIM(status)) IN ('received', 'processing', 'completed')");
                })
                ->latest()
                ->limit(4)
                ->get();
        }

        // Count Repair Orders for this client (excluding Draft status)
        $totalRepairs = RepairEntry::where(function ($q) use ($clientIds, $user, $palletNumbers) {
            if (!empty($clientIds)) {
                $q->whereIn('user_id', $clientIds);
            }
            $q->orWhereRaw('TRIM(LOWER(customer_email)) = ?', [trim(strtolower($user->email))])
              ->orWhere('customer_email', $user->email);
            if (!empty($palletNumbers)) {
                $q->orWhereIn('pallet_info', $palletNumbers);
            }
        })
        ->whereNotIn('status', ['Draft', 'draft'])
        ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) != 'draft'")
        ->count();

        return view('user.dashboard', compact(
            'totalIntakes',
            'totalItAssets',
            'totalConsignment',
            'totalDestruction',
            'totalUniversalWaste',
            'totalRepairs',
            'co2SavedTons',
            'recentIntakes',
            'recentDestruction',
            'recentUniversalWaste',
            'client'
        ));
    }
}
