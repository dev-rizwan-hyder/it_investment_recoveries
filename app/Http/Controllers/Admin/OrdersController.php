<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EbayOrder;
use App\Models\Order;
use App\Services\ShippoService;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Mail;
use App\Mail\OrderStatusUpdated;
use Illuminate\Validation\Rule;

class OrdersController extends Controller
{
    /**
     * Display a listing of all orders.
     */
    public function index(Request $request)
    {
        $ebayCount = Schema::hasTable('ebay_orders') ? EbayOrder::count() : 0;

        if ($request->input('source') === 'ebay') {
            return $this->ebayOrdersIndex($request, $ebayCount);
        }

        $query = Order::with(['user', 'items.inventory']);

        // Search functionality
        if ($request->filled('search')) {
            $searchTerm = trim((string) $request->search);
            $query->where(function ($q) use ($searchTerm) {
                $q->where('order_number', 'like', '%' . $searchTerm . '%')
                    ->orWhere('customer_name', 'like', '%' . $searchTerm . '%')
                    ->orWhere('customer_email', 'like', '%' . $searchTerm . '%')
                    ->orWhere('customer_phone', 'like', '%' . $searchTerm . '%')
                    ->orWhere('status', 'like', '%' . str_replace(' ', '_', $searchTerm) . '%')
                    ->orWhereHas('items', function ($itemQ) use ($searchTerm) {
                        $itemQ->where('product_name', 'like', '%' . $searchTerm . '%')
                            ->orWhere('device_type', 'like', '%' . $searchTerm . '%');
                    });

                if (stripos('in store payment', $searchTerm) !== false || stripos('in store purchased', $searchTerm) !== false) {
                    $q->orWhereIn('status', [Order::STATUS_IN_STORE_PURCHASED, Order::STATUS_IN_STORE_PAYMENT]);
                }
                if (stripos('online payment', $searchTerm) !== false || stripos('online purchased', $searchTerm) !== false) {
                    $q->orWhereIn('status', [Order::STATUS_ONLINE_PURCHASED, Order::STATUS_ONLINE_PAYMENT]);
                }
            });
        }

        // Status filter
        if ($request->filled('status') && $request->status !== 'All Statuses') {
            if (in_array($request->status, [Order::STATUS_IN_STORE_PURCHASED, Order::STATUS_IN_STORE_PAYMENT])) {
                $query->whereIn('status', [Order::STATUS_IN_STORE_PURCHASED, Order::STATUS_IN_STORE_PAYMENT]);
            } elseif (in_array($request->status, [Order::STATUS_ONLINE_PURCHASED, Order::STATUS_ONLINE_PAYMENT])) {
                $query->whereIn('status', [Order::STATUS_ONLINE_PURCHASED, Order::STATUS_ONLINE_PAYMENT]);
            } elseif (in_array($request->status, [Order::STATUS_SHIPPED, Order::STATUS_COMPLETED])) {
                $query->whereIn('status', [Order::STATUS_SHIPPED, Order::STATUS_COMPLETED]);
            } else {
                $query->where('status', $request->status);
            }
        }

        $orders = $query->latest('created_at')->paginate(15)->appends($request->all());
        $totalCount = Order::count();

        return view('admin.orders.index', [
            'orders' => $orders,
            'totalCount' => $totalCount,
            'ebayCount' => $ebayCount,
            'currentStatus' => $request->status ?? 'All Statuses'
        ]);
    }

    /**
     * eBay orders tab: lists orders synced into ebay_orders (same data as the eBay Sales report).
     */
    private function ebayOrdersIndex(Request $request, int $ebayCount)
    {
        if (!Schema::hasTable('ebay_orders')) {
            $orders = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);
        } else {
            $query = EbayOrder::with(['lineItems.inventory', 'localOrder']);

            if ($request->filled('search')) {
                $search = trim((string) $request->search);
                $query->where(function ($q) use ($search) {
                    $q->where('ebay_order_id', 'like', "%{$search}%")
                        ->orWhere('buyer_username', 'like', "%{$search}%")
                        ->orWhere('raw_data', 'like', "%{$search}%")
                        ->orWhereHas('lineItems', function ($li) use ($search) {
                            $li->where('title', 'like', "%{$search}%")
                                ->orWhere('sku', 'like', "%{$search}%")
                                ->orWhere('legacy_item_id', 'like', "%{$search}%");
                        });
                });
            }

            $status = (string) $request->input('ebay_status', '');
            if ($status === 'cancelled') {
                $query->whereRaw("UPPER(COALESCE(cancel_state, '')) IN ('CANCELED', 'CANCELLED')");
            } elseif ($status !== '') {
                $query->whereRaw("UPPER(COALESCE(cancel_state, '')) NOT IN ('CANCELED', 'CANCELLED')")
                    ->where('order_fulfillment_status', $status);
            }

            $orders = $query->orderByRaw('COALESCE(ebay_created_at, created_at) DESC')
                ->paginate(15)
                ->appends($request->all());
        }

        return view('admin.orders.index', [
            'source' => 'ebay',
            'ebayOrders' => $orders,
            'totalCount' => Order::count(),
            'ebayCount' => $ebayCount,
        ]);
    }

    /**
     * Display the specified order.
     */
    public function show($id)
    {
        $order = Order::with('user', 'items.inventory')->findOrFail($id);
        $salesInvoice = $order->sales_invoice;

        return view('admin.orders.show', compact('order', 'salesInvoice'));
    }

    /**
     * Generate and download a professional order receipt PDF.
     */
    public function receipt($id)
    {
        $order = Order::with('user', 'items.inventory')->findOrFail($id);

        $pdf = Pdf::loadView('admin.orders.receipt', [
            'order' => $order,
            'isPdf' => true,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('Order_Receipt_' . $order->order_number . '.pdf');
    }

    /**
     * Render a fast HTML receipt preview for the admin modal.
     */
    public function receiptPreview($id)
    {
        $order = Order::with('user', 'items.inventory')->findOrFail($id);

        return response()
            ->view('admin.orders.receipt', [
                'order' => $order,
                'isPdf' => false,
            ])
            ->header('Cache-Control', 'private, max-age=60');
    }

    /**
     * Retrieve and print or view the shipping label for an order.
     */
    public function shippingLabel(Request $request, $id)
    {
        $order = Order::findOrFail($id);

        $labelUrl = $order->shipping_label_url;
        $synced = null;

        // If not in database, attempt to fetch/sync from Shippo
        if (!$labelUrl) {
            $synced = $order->syncShippoTransaction();
            if ($synced['success'] && $synced['label_url']) {
                $labelUrl = $synced['label_url'];
            } else {
                $labelUrl = $order->findShippingLabelInShippo();
                $synced = $labelUrl ? ['success' => true, 'label_url' => $labelUrl] : null;
            }

            $order->refresh();
        }

        if (!$labelUrl) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $synced['error'] ?? "No shipping label was found in Shippo for Order #{$order->order_number}.",
                    'transaction_status' => $order->shippo_transaction_status,
                    'tracking_status' => $order->shippo_tracking_status,
                ], 404);
            }

            return redirect()->route('admin.orders.show', $order->id)
                ->with('error', $synced['error'] ?? "No shipping label was found in Shippo for Order #{$order->order_number}. This order may be a store pickup or the shipping label has not been generated yet.");
        }

        // Tracking was synced but there is no printable label yet.
        if ($synced && empty($synced['label_url']) && !empty($synced['tracking_number'])) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Tracking number synced from Shippo, but no printable label is available yet.',
                    'label_url' => null,
                    'tracking_number' => $order->tracking_number,
                    'carrier' => $order->carrier,
                    'transaction_status' => $order->shippo_transaction_status,
                    'tracking_status' => $order->shippo_tracking_status,
                ]);
            }

            return redirect()->route('admin.orders.show', $order->id)
                ->with('info', 'Tracking number synced from Shippo, but no printable label is available yet.');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'label_url' => $labelUrl,
                'tracking_number' => $order->tracking_number,
                'carrier' => $order->carrier,
                'transaction_status' => $order->shippo_transaction_status,
                'tracking_status' => $order->shippo_tracking_status,
            ]);
        }

        return redirect()->away($labelUrl);
    }

    /**
     * Sync shipping label and tracking directly from Shippo API.
     */
    public function syncShippoLabel(Request $request, $id)
    {
        $order = Order::findOrFail($id);
        $synced = $order->syncShippoTransaction();

        if (! $synced['success']) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $synced['error'] ?? "No matching shipping label was found in Shippo for Order #{$order->order_number}.",
                    'transaction_status' => $order->shippo_transaction_status,
                    'tracking_status' => $order->shippo_tracking_status,
                ], 404);
            }

            return redirect()->route('admin.orders.show', $order->id)
                ->with('error', $synced['error'] ?? "No matching shipping label was found in Shippo for Order #{$order->order_number}.");
        }

        $labelUrl = $synced['label_url'] ?? null;

        if (! $labelUrl) {
            // Fall back to searching Shippo by order number or rate
            $labelUrl = $order->findShippingLabelInShippo();
            $synced = $labelUrl ? ['success' => true, 'label_url' => $labelUrl] : $synced;
        }

        if (! $labelUrl) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => "No matching shipping label was found in Shippo for Order #{$order->order_number}.",
                    'transaction_status' => $order->shippo_transaction_status,
                    'tracking_status' => $order->shippo_tracking_status,
                ], 404);
            }

            return redirect()->route('admin.orders.show', $order->id)
                ->with('error', "No matching shipping label was found in Shippo for Order #{$order->order_number}.");
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Shipping label found and synced from Shippo!',
                'label_url' => $labelUrl,
                'tracking_number' => $order->tracking_number,
                'carrier' => $order->carrier,
                'transaction_status' => $order->shippo_transaction_status,
                'tracking_status' => $order->shippo_tracking_status,
            ]);
        }

        return redirect()->route('admin.orders.show', $order->id)
            ->with('success', 'Shipping label successfully fetched from Shippo!');
    }

    /**
     * Update order status.
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => ['required', Rule::in(Order::statusValues())],
        ]);

        $status = $request->status === Order::STATUS_COMPLETED ? Order::STATUS_SHIPPED : $request->status;

        $order = Order::findOrFail($id);
        $order->update(['status' => $status]);

        $this->sendStatusUpdateEmail($order);

        return redirect()->back()
            ->with('success', 'Order status updated successfully!');
    }

    /**
     * Update the status of multiple orders.
     */
    public function bulkUpdateStatus(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'required|integer|distinct|exists:orders,id',
            'status' => ['required', Rule::in(Order::statusValues())],
        ]);

        $status = $validated['status'] === Order::STATUS_COMPLETED ? Order::STATUS_SHIPPED : $validated['status'];

        $orders = DB::transaction(function () use ($validated, $status) {
            $orders = Order::whereIn('id', $validated['ids'])->get();

            foreach ($orders as $order) {
                $order->update(['status' => $status]);
            }

            return $orders;
        });

        foreach ($orders as $order) {
            $this->sendStatusUpdateEmail($order);
        }

        return redirect()->back()
            ->with('success', "{$orders->count()} order(s) updated successfully!");
    }

    /**
     * Delete a single order.
     */
    public function destroy($id)
    {
        $order = Order::findOrFail($id);
        $order->delete();

        return redirect()->back()
            ->with('success', 'Order deleted successfully!');
    }

    /**
     * Delete multiple orders.
     */
    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'required|integer|distinct|exists:orders,id',
        ]);

        $deletedCount = DB::transaction(function () use ($validated) {
            return Order::whereIn('id', $validated['ids'])->delete();
        });

        return redirect()->back()
            ->with('success', "{$deletedCount} order(s) deleted successfully!");
    }

    /**
     * Update order payment method.
     */
    public function updatePaymentMethod(Request $request, $id)
    {
        $request->validate([
            'payment_method' => ['required', Rule::in(['cash', 'cheque', 'square_card', 'card'])],
        ]);

        $order = Order::findOrFail($id);
        $order->update([
            'payment_method' => $request->payment_method,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        return redirect()->back()
            ->with('success', 'Order payment method updated successfully!');
    }

    /**
     * Update order payment status.
     */
    public function updatePaymentStatus(Request $request, $id)
    {
        $request->validate([
            'payment_status' => ['required', Rule::in(Order::paymentStatusValues())],
        ]);

        $order = Order::findOrFail($id);
        $order->update(['payment_status' => $request->payment_status]);

        return redirect()->back()
            ->with('success', 'Order payment status updated successfully!');
    }

    /**
     * Export orders to CSV.
     */
    public function exportCsv(Request $request)
    {
        $query = Order::with(['user', 'items.inventory']);

        if ($request->filled('status'))
            $query->where('status', $request->status);
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(fn($q) => 
                $q->where('order_number', 'like', "%$searchTerm%")
                  ->orWhere('customer_name', 'like', "%$searchTerm%")
                  ->orWhereHas('items', function ($itemQ) use ($searchTerm) {
                      $itemQ->where('product_name', 'like', "%$searchTerm%")
                          ->orWhere('device_type', 'like', "%$searchTerm%");
                  })
            );
        }

        $orders = $query->get();
        $fileName = 'Orders_Report_' . now()->format('Y-m-d') . '.csv';

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $columns = ['Order #', 'Customer', 'Items', 'Email', 'Phone', 'Quantity', 'Total', 'Order Status', 'Payment Status', 'Date'];

        $callback = function () use ($orders, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($orders as $order) {
                $itemNames = $order->items->map(fn($item) => $item->product_name ?: ($item->device_type ?: 'Product'))->implode('; ');
                fputcsv($file, [
                    $order->order_number,
                    $order->customer_name,
                    $itemNames,
                    $order->customer_email,
                    $order->customer_phone,
                    $order->items->sum('quantity'),
                    '$' . number_format($order->total, 2),
                    $order->status,
                    $order->payment_status_label,
                    $order->formatPlacedAtDenver('M d, Y H:i T')
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function sendStatusUpdateEmail(Order $order): void
    {
        if (empty($order->customer_email)) {
            return;
        }

        dispatch(function () use ($order) {
            try {
                Mail::to($order->customer_email)->send(new OrderStatusUpdated($order));
            } catch (\Exception $e) {
                \Log::warning('Failed to send order status update email', [
                    'order_id' => $order->id,
                    'email' => $order->customer_email,
                    'error' => $e->getMessage(),
                ]);
            }
        })->afterResponse();
    }
}
