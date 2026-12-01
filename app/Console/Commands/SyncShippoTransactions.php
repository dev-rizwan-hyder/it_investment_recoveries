<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\ShippoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;

class SyncShippoTransactions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shippo:sync-transactions 
                            {--limit= : Maximum number of orders to sync per run}
                            {--order-id= : Sync a specific order ID}
                            {--force : Force sync even if recently synced}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize Shippo transaction and tracking statuses for orders';

    /**
     * Minimum minutes between automatic syncs for the same order.
     */
    const MIN_SYNC_INTERVAL_MINUTES = 15;

    /**
     * Transaction statuses that should be auto-refreshed (still processing).
     */
    const PROCESSING_STATUSES = [
        ShippoService::TX_STATUS_WAITING,
        ShippoService::TX_STATUS_QUEUED,
    ];

    /**
     * Tracking statuses that are NOT terminal (should keep being updated).
     */
    const NON_TERMINAL_TRACKING = [
        ShippoService::TRACK_STATUS_UNKNOWN,
        ShippoService::TRACK_STATUS_PRE_TRANSIT,
        ShippoService::TRACK_STATUS_TRANSIT,
    ];

    /**
     * Execute the console command.
     */
    public function handle(ShippoService $shippo): int
    {
        if (! $shippo->isConfigured()) {
            $this->error('Shippo API key is not configured or is invalid.');
            Log::error('Shippo sync aborted: API key not configured');
            return Command::FAILURE;
        }

        $orderId = trim((string) $this->option('order-id'));
        $limit = $this->option('limit') ? (int) $this->option('limit') : 100;
        $force = (bool) $this->option('force');

        $this->info('====================================================');
        $this->info('   Shippo Transaction & Tracking Synchronization    ');
        $this->info('====================================================');

        if ($orderId !== '') {
            $this->line("Syncing specific order: {$orderId}...");
            $order = Order::find($orderId);
            if (! $order) {
                $this->error("Order #{$orderId} not found.");
                return Command::FAILURE;
            }
            $this->syncOrder($order, $shippo, $force);
            $this->info('Order synchronization completed.');
            return Command::SUCCESS;
        }

        $query = Order::whereNotNull('shippo_transaction_id')
            ->where('fulfillment_type', '!=', 'store_pickup');

        if (! $force) {
            // Only sync orders that are due for a refresh
            $query->where(function ($q) {
                $q->whereNull('shippo_last_synced_at')
                    ->orWhere('shippo_last_synced_at', '<=', now()->subMinutes(self::MIN_SYNC_INTERVAL_MINUTES));
            });
        }

        // Prioritize processing transactions first
        $query->orderByRaw(
            "CASE WHEN shippo_transaction_status IN ('" . implode("','", self::PROCESSING_STATUSES) . "') THEN 0 ELSE 1 END, shippo_last_synced_at ASC NULLS FIRST"
        );

        $orders = $query->limit($limit)->get();
        $total = $orders->count();

        if ($total === 0) {
            $this->info('No orders due for Shippo synchronization.');
            return Command::SUCCESS;
        }

        $this->line("Found {$total} order(s) to sync.");
        $this->newLine();

        $synced = 0;
        $failed = 0;
        $skipped = 0;

        foreach ($orders as $order) {
            $this->syncOrder($order, $shippo, $force);
            $synced++;
        }

        $this->newLine();
        $this->info('----------------- Sync Summary -----------------');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Orders Processed', $synced],
                ['Orders Failed', $failed],
                ['Orders Skipped', $skipped],
            ]
        );

        $this->info('Shippo transaction synchronization completed.');
        return Command::SUCCESS;
    }

    /**
     * Sync a single order's Shippo transaction and tracking.
     */
    protected function syncOrder(Order $order, ShippoService $shippo, bool $force): void
    {
        $orderNumber = $order->order_number;
        $txId = $order->shippo_transaction_id;

        $this->line("  [Order #{$orderNumber}] Shippo TX: {$txId}");

        // Skip store pickup orders
        if ($order->fulfillment_type === 'store_pickup') {
            $this->info('    Skipping: store pickup order');
            return;
        }

        // Skip if no transaction ID
        if (empty($txId)) {
            $this->info('    Skipping: no Shippo transaction ID');
            return;
        }

        // Check sync interval unless forced
        if (! $force && $order->shippo_last_synced_at) {
            $lastSynced = Carbon::parse($order->shippo_last_synced_at);
            if ($lastSynced->diffInMinutes(now()) < self::MIN_SYNC_INTERVAL_MINUTES) {
                $this->info("    Skipping: synced {$lastSynced->diffInMinutes(now())} minutes ago");
                return;
            }
        }

        try {
            $result = $order->syncShippoTransaction();

            if (! $result['success']) {
                $failed++;
                $this->error("    Failed: {$result['error']}");
                Log::warning("Shippo sync failed for order #{$order->id} ({$orderNumber})", [
                    'order_id' => $order->id,
                    'order_number' => $orderNumber,
                    'shippo_transaction_id' => $txId,
                    'error' => $result['error'],
                ]);
                return;
            }

            $txStatus = $result['transaction_status'] ?? $order->shippo_transaction_status;
            $trackStatus = $result['tracking_status'] ?? $order->shippo_tracking_status;
            $hasLabel = ! empty($result['label_url']);
            $hasTracking = ! empty($result['tracking_number']);

            $statusColor = match ($txStatus) {
                ShippoService::TX_STATUS_SUCCESS => 'green',
                ShippoService::TX_STATUS_WAITING,
                ShippoService::TX_STATUS_QUEUED => 'yellow',
                ShippoService::TX_STATUS_ERROR,
                ShippoService::TX_STATUS_REFUNDED,
                ShippoService::TX_STATUS_REFUND_PENDING,
                ShippoService::TX_STATUS_REFUND_REJECTED => 'red',
                default => 'gray',
            };

            $this->info("    <{$statusColor}>Transaction: {$txStatus}</>");
            $this->info("    Label: " . ($hasLabel ? 'available' : 'not available'));
            $this->info("    Tracking: " . ($hasTracking ? $result['tracking_number'] : 'N/A') . " ({$trackStatus})");

            if (! empty($result['messages'])) {
                $this->warn("    Messages: " . implode('; ', $result['messages']));
            }

            Log::info("Shippo sync succeeded for order #{$order->id} ({$orderNumber})", [
                'order_id' => $order->id,
                'order_number' => $orderNumber,
                'shippo_transaction_id' => $txId,
                'transaction_status' => $txStatus,
                'tracking_status' => $trackStatus,
                'label_url' => $result['label_url'],
                'tracking_number' => $result['tracking_number'],
            ]);

        } catch (\Throwable $e) {
            $failed++;
            $this->error("    Exception: " . $e->getMessage());
            Log::error("Shippo sync exception for order #{$order->id} ({$orderNumber})", [
                'order_id' => $order->id,
                'order_number' => $orderNumber,
                'shippo_transaction_id' => $txId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
