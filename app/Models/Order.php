<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
use App\Services\ShippoService;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    public const DENVER_TIMEZONE = 'America/Denver';

    public const STATUS_IN_STORE_RESERVED = 'in_store_reserved';
    public const STATUS_IN_STORE_PURCHASED = 'in_store_purchased';
    public const STATUS_ONLINE_PURCHASED = 'online_purchased';
    public const STATUS_IN_STORE_PAYMENT = 'in_store_payment';
    public const STATUS_ONLINE_PAYMENT = 'online_payment';
    public const STATUS_READY_FOR_PICKUP = 'ready_for_pickup';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_READY_FOR_SHIPMENT = 'ready_for_shipment';
    public const STATUS_COMPLETED = 'completed';

    public const PAYMENT_STATUS_PENDING = 'pending';
    public const PAYMENT_STATUS_PAID = 'paid';
    public const PAYMENT_STATUS_FAILED = 'failed';
    public const PAYMENT_STATUS_REFUNDED = 'refunded';
    public const PAYMENT_STATUS_CANCELLED = 'cancelled';

    public const STATUS_CHOICES = [
        self::STATUS_IN_STORE_RESERVED => 'In store reserved',
        self::STATUS_IN_STORE_PURCHASED => 'In store payment',
        self::STATUS_ONLINE_PURCHASED => 'Online payment',
        self::STATUS_READY_FOR_PICKUP => 'Ready for pickup',
        self::STATUS_SHIPPED => 'Shipped & Completed',
        self::STATUS_CANCELLED => 'Cancelled',
        self::STATUS_READY_FOR_SHIPMENT => 'Ready for shipment',
    ];

    public const STATUS_BADGE_CLASSES = [
        self::STATUS_IN_STORE_RESERVED => 'bg-amber-100 text-amber-700',
        self::STATUS_IN_STORE_PURCHASED => 'bg-sky-100 text-sky-700',
        self::STATUS_ONLINE_PURCHASED => 'bg-emerald-100 text-emerald-700',
        self::STATUS_IN_STORE_PAYMENT => 'bg-sky-100 text-sky-700',
        self::STATUS_ONLINE_PAYMENT => 'bg-emerald-100 text-emerald-700',
        self::STATUS_READY_FOR_PICKUP => 'bg-blue-100 text-blue-700',
        self::STATUS_SHIPPED => 'bg-indigo-100 text-indigo-700',
        self::STATUS_CANCELLED => 'bg-red-100 text-red-700',
        self::STATUS_READY_FOR_SHIPMENT => 'bg-violet-100 text-violet-700',
        self::STATUS_COMPLETED => 'bg-emerald-100 text-emerald-700',
    ];

    public const STATUS_SELECT_CLASSES = [
        self::STATUS_IN_STORE_RESERVED => 'bg-yellow-50 text-yellow-800 border-yellow-200 focus:ring-yellow-200',
        self::STATUS_IN_STORE_PURCHASED => 'bg-sky-50 text-sky-800 border-sky-200 focus:ring-sky-200',
        self::STATUS_ONLINE_PURCHASED => 'bg-emerald-50 text-emerald-800 border-emerald-200 focus:ring-emerald-200',
        self::STATUS_IN_STORE_PAYMENT => 'bg-sky-50 text-sky-800 border-sky-200 focus:ring-sky-200',
        self::STATUS_ONLINE_PAYMENT => 'bg-emerald-50 text-emerald-800 border-emerald-200 focus:ring-emerald-200',
        self::STATUS_READY_FOR_PICKUP => 'bg-amber-50 text-amber-800 border-amber-200 focus:ring-amber-200',
        self::STATUS_SHIPPED => 'bg-purple-50 text-purple-800 border-purple-200 focus:ring-purple-200',
        self::STATUS_CANCELLED => 'bg-red-50 text-red-800 border-red-200 focus:ring-red-200',
        self::STATUS_READY_FOR_SHIPMENT => 'bg-blue-50 text-blue-800 border-blue-200 focus:ring-blue-200',
        self::STATUS_COMPLETED => 'bg-teal-50 text-teal-800 border-teal-200 focus:ring-teal-200',
    ];

    public const PAYMENT_STATUS_CHOICES = [
        self::PAYMENT_STATUS_PENDING => 'Pending',
        self::PAYMENT_STATUS_PAID => 'Paid',
        self::PAYMENT_STATUS_FAILED => 'Failed',
        self::PAYMENT_STATUS_REFUNDED => 'Refunded',
        self::PAYMENT_STATUS_CANCELLED => 'Cancelled',
    ];

    public const PAYMENT_STATUS_BADGE_CLASSES = [
        self::PAYMENT_STATUS_PENDING => 'bg-amber-100 text-amber-700',
        self::PAYMENT_STATUS_PAID => 'bg-emerald-100 text-emerald-700',
        self::PAYMENT_STATUS_FAILED => 'bg-red-100 text-red-700',
        self::PAYMENT_STATUS_REFUNDED => 'bg-sky-100 text-sky-700',
        self::PAYMENT_STATUS_CANCELLED => 'bg-slate-200 text-slate-700',
    ];

    protected $fillable = [
        'user_id',
        'order_number',
        'subtotal',
        'discount',
        'discount_code',
        'shipping',
        'total',
        'status',
        'payment_method',
        'payment_id',
        'payment_status',
        'fulfillment_type',
        'customer_name',
        'customer_email',
        'customer_phone',
        'shipping_address',
        'pickup_contact_name',
        'pickup_contact_phone',
        'pickup_location',
        'pickup_slot',
        'shipping_selection_payload',
        'shippo_shipment_id',
        'shippo_rate_id',
        'shippo_transaction_id',
        'shippo_transaction_status',
        'shippo_tracking_status',
        'shippo_tracking_url',
        'shippo_transaction_messages',
        'shippo_last_synced_at',
        'tracking_number',
        'carrier',
        'label_url',
        'label_image_url',
        'shipping_status',
        'notes',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'shipping_selection_payload' => 'array',
        'discount' => 'float',
        'shippo_transaction_messages' => 'array',
        'shippo_last_synced_at' => 'datetime',
    ];

    public static function statusChoices(): array
    {
        return self::STATUS_CHOICES;
    }

    public static function statusValues(): array
    {
        return array_unique(array_merge(array_keys(self::STATUS_CHOICES), [self::STATUS_COMPLETED]));
    }

    public static function statusLabel(?string $status): string
    {
        if ($status === self::STATUS_COMPLETED) {
            return 'Shipped & Completed';
        }

        return self::STATUS_CHOICES[$status] ?? ucwords(str_replace('_', ' ', (string) $status));
    }

    public static function statusBadgeClass(?string $status): string
    {
        if ($status === self::STATUS_COMPLETED) {
            return self::STATUS_BADGE_CLASSES[self::STATUS_SHIPPED] ?? 'bg-indigo-100 text-indigo-700';
        }

        return self::STATUS_BADGE_CLASSES[$status] ?? 'bg-slate-100 text-slate-700';
    }

    public static function statusSelectClass(?string $status): string
    {
        if ($status === self::STATUS_COMPLETED) {
            return self::STATUS_SELECT_CLASSES[self::STATUS_SHIPPED] ?? 'bg-purple-50 text-purple-800 border-purple-200 focus:ring-purple-200';
        }

        return self::STATUS_SELECT_CLASSES[$status] ?? 'bg-slate-50 text-slate-700 border-slate-200 focus:ring-slate-200';
    }

    public static function paymentStatusChoices(): array
    {
        return self::PAYMENT_STATUS_CHOICES;
    }

    public static function paymentStatusValues(): array
    {
        return array_keys(self::PAYMENT_STATUS_CHOICES);
    }

    public static function paymentStatusLabel(?string $status): string
    {
        if (empty($status)) {
            return self::PAYMENT_STATUS_CHOICES[self::PAYMENT_STATUS_PENDING];
        }

        return self::PAYMENT_STATUS_CHOICES[$status] ?? ucwords(str_replace('_', ' ', (string) $status));
    }

    public static function paymentStatusBadgeClass(?string $status): string
    {
        if (empty($status)) {
            return self::PAYMENT_STATUS_BADGE_CLASSES[self::PAYMENT_STATUS_PENDING];
        }

        return self::PAYMENT_STATUS_BADGE_CLASSES[$status] ?? 'bg-slate-100 text-slate-700';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabel($this->status);
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return self::paymentStatusLabel($this->payment_status);
    }

    public function placedAtDenver(): ?Carbon
    {
        return $this->created_at?->copy()->timezone(self::DENVER_TIMEZONE);
    }

    public function formatPlacedAtDenver(string $format = 'M d, Y h:i A T', string $fallback = 'N/A'): string
    {
        return $this->placedAtDenver()?->format($format) ?? $fallback;
    }

    public function getTaxAttribute($value): float
    {
        if ($value !== null) {
            return (float) $value;
        }

        $discountedSubtotal = (float) $this->subtotal - (float) ($this->discount ?? 0);
        $tax = (float) $this->total - $discountedSubtotal - (float) $this->shipping;

        return round(max(0, $tax), 2);
    }

    /**
     * Get the user who owns the order
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the order items
     */
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Associated Sales Invoices
     */
    public function salesInvoices()
    {
        return $this->hasMany(SalesInvoice::class, 'order_id');
    }

    /**
     * Get the latest sales invoice for this order
     */
    public function getSalesInvoiceAttribute(): ?SalesInvoice
    {
        if (Schema::hasColumn('sales_invoices', 'order_id')) {
            $invoice = SalesInvoice::where('order_id', $this->id)->latest('id')->first();
            if ($invoice) {
                return $invoice;
            }
        }

        return SalesInvoice::where(function ($q) {
            $q->where('message', 'like', "%Order #{$this->order_number}%");
            if (!empty($this->id)) {
                $q->orWhere('message', 'like', "%Order ID #{$this->id}%");
            }
        })->latest('id')->first();
    }

    /**
     * Generate unique order number
     */
    public static function generateOrderNumber()
    {
        $prefix = 'ORD';
        $timestamp = now()->format('YmdHis');
        $random = str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        return $prefix . $timestamp . $random;
    }

    /**
     * Get all product images for this order, grouped with product information.
     */
    public function getProductImagesGrouped(): array
    {
        $groups = [];
        foreach ($this->items as $item) {
            $urls = $item->photo_urls;
            $productName = $item->product_name ?: ($item->device_type ?: 'Product');
            $groups[] = [
                'item_id' => $item->id,
                'product_name' => $productName,
                'device_type' => $item->device_type,
                'quantity' => (int) ($item->quantity ?? 1),
                'unit_price' => (float) ($item->unit_price ?? 0),
                'total_price' => (float) ($item->total_price ?? 0),
                'photos' => $urls,
                'first_photo' => $urls[0] ?? asset('images/placeholder.png'),
                'has_real_photos' => !empty($urls),
            ];
        }

        return $groups;
    }

    /**
     * Get a flat list of all product photo URLs across all items in this order.
     */
    public function getAllProductPhotoUrls(): array
    {
        $urls = [];
        foreach ($this->items as $item) {
            foreach ($item->photo_urls as $url) {
                $urls[] = $url;
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * Check if this order has a printable shipping label available.
     *
     * A Shippo Transaction ID alone is not proof of a generated label.
     * Returns true only when a valid label URL exists on the order.
     */
    public function hasShippingLabel(): bool
    {
        return !empty($this->label_url) || !empty($this->label_image_url);
    }

    /**
     * Get the resolved, browser-accessible shipping label URL.
     */
    public function getShippingLabelUrlAttribute(): ?string
    {
        $raw = $this->label_url ?: $this->label_image_url;
        if (empty($raw)) {
            return null;
        }

        $raw = trim((string) $raw);
        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://') || str_starts_with($raw, 'data:')) {
            return $raw;
        }

        $clean = ltrim($raw, '/');
        if (str_starts_with($clean, 'storage/')) {
            return asset($clean);
        }

        return asset('storage/' . $clean);
    }

    /**
     * Determine if the Shippo transaction is in a terminal (non-processing) state.
     */
    public function isShippoTransactionTerminal(): bool
    {
        return in_array($this->shippo_transaction_status, [
            ShippoService::TX_STATUS_SUCCESS,
            ShippoService::TX_STATUS_ERROR,
            ShippoService::TX_STATUS_REFUNDED,
            ShippoService::TX_STATUS_REFUND_PENDING,
            ShippoService::TX_STATUS_REFUND_REJECTED,
        ], true);
    }

    /**
     * Sync the Shippo transaction details and tracking for this order.
     *
     * Persists transaction status, label URL, tracking number, carrier,
     * tracking URL, messages, and last synced timestamp.
     *
     * @return array{
     *     success: bool,
     *     transaction_status: string|null,
     *     tracking_status: string|null,
     *     label_url: string|null,
     *     tracking_number: string|null,
     *     tracking_url: string|null,
     *     carrier: string|null,
     *     messages: array|null,
     *     error: string|null
     * }
     */
    public function syncShippoTransaction(): array
    {
        $result = [
            'success' => false,
            'transaction_status' => null,
            'tracking_status' => null,
            'label_url' => null,
            'tracking_number' => null,
            'tracking_url' => null,
            'carrier' => null,
            'messages' => null,
            'error' => null,
        ];

        if (empty($this->shippo_transaction_id)) {
            $result['error'] = 'No Shippo transaction ID on this order.';
            return $result;
        }

        $shippo = app(ShippoService::class);
        if (! $shippo->isConfigured()) {
            $result['error'] = 'Shippo API key is not configured or is invalid.';
            return $result;
        }

        $response = $shippo->getTransaction($this->shippo_transaction_id);
        if (! $response['success']) {
            $result['error'] = $response['error'] ?? 'Failed to retrieve Shippo transaction.';
            $result['transaction_status'] = $this->shippo_transaction_status;
            $result['tracking_status'] = $this->shippo_tracking_status;
            $result['label_url'] = $this->label_url;
            $result['tracking_number'] = $this->tracking_number;
            $result['carrier'] = $this->carrier;
            $result['tracking_url'] = $this->shippo_tracking_url;
            $result['messages'] = $this->shippo_transaction_messages;
            return $result;
        }

        $data = $response['data'] ?? [];
        $rawTxStatus = $data['status'] ?? null;
        $txStatus = $shippo->normalizeTransactionStatus($rawTxStatus);

        $labelUrl = $data['label_url'] ?? null;
        $trackingNumber = $data['tracking_number'] ?? null;
        $trackingUrl = $data['tracking_url'] ?? null;
        $rate = is_array($data['rate'] ?? null) ? $data['rate'] : [];
        $carrier = $rate['provider'] ?? null;
        $rawMessages = $data['messages'] ?? [];
        $messages = is_array($rawMessages) ? $rawMessages : (is_string($rawMessages) ? [$rawMessages] : []);

        // Only overwrite tracking fields when the API returns a non-empty value,
        // preserving existing valid tracking information.
        $updateData = [
            'shippo_transaction_status' => $txStatus,
            'shippo_last_synced_at' => now(),
        ];

        if ($labelUrl) {
            $updateData['label_url'] = $labelUrl;
        }
        if ($trackingNumber) {
            $updateData['tracking_number'] = $trackingNumber;
        }
        if ($carrier) {
            $updateData['carrier'] = $carrier;
        }
        if ($trackingUrl) {
            $updateData['shippo_tracking_url'] = $trackingUrl;
        }
        if (! empty($messages)) {
            $updateData['shippo_transaction_messages'] = $messages;
        }

        $this->update($updateData);
        $this->refresh();

        // Sync tracking status separately when we have a carrier + tracking number
        // and the shipment is not yet in a terminal delivery state.
        $trackingResult = null;
        if ($carrier && $trackingNumber && ! in_array($this->shippo_tracking_status, [
            ShippoService::TRACK_STATUS_DELIVERED,
            ShippoService::TRACK_STATUS_RETURNED,
            ShippoService::TRACK_STATUS_FAILURE,
        ], true)) {
            $trackingResult = $this->syncTrackingFromShippo($shippo, $carrier, $trackingNumber);
        }

        $result['success'] = true;
        $result['transaction_status'] = $this->shippo_transaction_status;
        $result['tracking_status'] = $this->shippo_tracking_status ?? ($trackingResult['tracking_status'] ?? null);
        $result['label_url'] = $this->label_url;
        $result['tracking_number'] = $this->tracking_number;
        $result['tracking_url'] = $this->shippo_tracking_url;
        $result['carrier'] = $this->carrier;
        $result['messages'] = $this->shippo_transaction_messages;

        return $result;
    }

    /**
     * Sync tracking status from Shippo's tracking API.
     *
     * @param \App\Services\ShippoService $shippo
     * @param string $carrier
     * @param string $trackingNumber
     * @return array{success: bool, tracking_status: string|null, tracking_url: string|null, error: string|null}
     */
    protected function syncTrackingFromShippo(ShippoService $shippo, string $carrier, string $trackingNumber): array
    {
        $result = [
            'success' => false,
            'tracking_status' => null,
            'tracking_url' => null,
            'error' => null,
        ];

        $response = $shippo->getTracking($carrier, $trackingNumber);
        if (! $response['success']) {
            $result['error'] = $response['error'] ?? 'Failed to retrieve tracking info.';
            $result['tracking_status'] = $this->shippo_tracking_status;
            $result['tracking_url'] = $this->shippo_tracking_url;
            return $result;
        }

        $data = $response['data'] ?? [];
        $status = $data['status'] ?? null;
        $trackStatus = $shippo->normalizeTrackingStatus($status);
        $trackUrl = $data['tracking_url'] ?? $data['url'] ?? null;

        $updateData = ['shippo_tracking_status' => $trackStatus];
        if ($trackUrl) {
            $updateData['shippo_tracking_url'] = $trackUrl;
        }

        $this->update($updateData);
        $this->refresh();

        $result['success'] = true;
        $result['tracking_status'] = $this->shippo_tracking_status;
        $result['tracking_url'] = $this->shippo_tracking_url;

        return $result;
    }

    /**
     * Legacy: Search Shippo API for any transaction matching this order number or rate.
     * Kept for backward compatibility; prefers syncShippoTransaction().
     */
    public function findShippingLabelInShippo(): ?string
    {
        $shippo = app(ShippoService::class);
        if (! $shippo->isConfigured()) {
            return null;
        }

        $rateId = $this->shippo_rate_id;
        if (!$rateId && is_array($this->shipping_selection_payload)) {
            $rateId = $this->shipping_selection_payload['id'] ?? ($this->shipping_selection_payload['rate_id'] ?? null);
        }

        try {
            $response = \Illuminate\Support\Facades\Http::withHeaders([
                'Authorization' => 'ShippoToken ' . $shippo->apiKey,
            ])->acceptJson()->get('https://api.goshippo.com/transactions/?results=50');

            if ($response->successful()) {
                $transactions = $response->json('results', []);
                foreach ($transactions as $tx) {
                    $metadata = (string) ($tx['metadata'] ?? '');
                    $txRate = is_array($tx['rate'] ?? null) ? ($tx['rate']['object_id'] ?? '') : (string) ($tx['rate'] ?? '');

                    if (
                        (!empty($metadata) && (str_contains($metadata, $this->order_number) || str_contains($metadata, (string) $this->id))) ||
                        (!empty($rateId) && $txRate === $rateId)
                    ) {
                        $labelUrl = $tx['label_url'] ?? null;
                        if ($labelUrl) {
                            $carrier = is_array($tx['rate'] ?? null) ? ($tx['rate']['provider'] ?? null) : null;
                            $this->update([
                                'shippo_transaction_id' => $tx['object_id'] ?? null,
                                'shippo_transaction_status' => $shippo->normalizeTransactionStatus($tx['status'] ?? null),
                                'label_url' => $labelUrl,
                                'tracking_number' => $tx['tracking_number'] ?? $this->tracking_number,
                                'carrier' => $carrier ?? $this->carrier,
                                'shippo_last_synced_at' => now(),
                            ]);
                            return $labelUrl;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Shippo lookup failed for order #{$this->id}: " . $e->getMessage());
        }

        return null;
    }
}
