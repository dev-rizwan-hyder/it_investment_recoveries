<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ShippoService
{
    const BASE_URL = 'https://api.goshippo.com';

    // Transaction statuses
    const TX_STATUS_SUCCESS = 'SUCCESS';
    const TX_STATUS_WAITING = 'WAITING';
    const TX_STATUS_QUEUED = 'QUEUED';
    const TX_STATUS_ERROR = 'ERROR';
    const TX_STATUS_REFUNDED = 'REFUNDED';
    const TX_STATUS_REFUND_PENDING = 'REFUNDPENDING';
    const TX_STATUS_REFUND_REJECTED = 'REFUNDREJECTED';

    // Tracking statuses
    const TRACK_STATUS_UNKNOWN = 'UNKNOWN';
    const TRACK_STATUS_PRE_TRANSIT = 'PRE_TRANSIT';
    const TRACK_STATUS_TRANSIT = 'TRANSIT';
    const TRACK_STATUS_DELIVERED = 'DELIVERED';
    const TRACK_STATUS_RETURNED = 'RETURNED';
    const TRACK_STATUS_FAILURE = 'FAILURE';

    protected ?string $apiKey;
    protected int $timeout;

    public function __construct(?string $apiKey = null, int $timeout = 30)
    {
        $this->apiKey = $apiKey ?? config('shippo.api_key') ?? env('SHIPPO_API_KEY');
        $this->timeout = $timeout;
    }

    public function isConfigured(): bool
    {
        return ! empty($this->apiKey) && ! str_contains($this->apiKey, 'xxxxxxxx');
    }

    protected function headers(): array
    {
        return [
            'Authorization' => 'ShippoToken ' . $this->apiKey,
            'Accept' => 'application/json',
        ];
    }

    /**
     * Retrieve a single Shippo transaction by ID.
     *
     * @return array{success: bool, data?: array, error?: string, status_code?: int}
     */
    public function getTransaction(string $transactionId): array
    {
        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'Shippo API key is not configured or is invalid.',
                'status_code' => 0,
            ];
        }

        try {
            $response = Http::withHeaders($this->headers())
                ->timeout($this->timeout)
                ->get(self::BASE_URL . "/transactions/{$transactionId}/");

            if ($response->successful()) {
                return ['success' => true, 'data' => $response->json(), 'status_code' => $response->status()];
            }

            return [
                'success' => false,
                'error' => $this->extractErrorMessage($response),
                'status_code' => $response->status(),
            ];
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('Shippo connection error for transaction ' . $transactionId, ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'error' => 'Unable to connect to Shippo API. Please try again later.',
                'status_code' => 0,
            ];
        } catch (\Illuminate\Http\Client\RequestException $e) {
            Log::error('Shippo request error for transaction ' . $transactionId, ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'error' => 'Shippo API request failed: ' . $e->getMessage(),
                'status_code' => $e->response?->status() ?? 0,
            ];
        } catch (\Throwable $e) {
            Log::error('Shippo unexpected error for transaction ' . $transactionId, ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'error' => 'Unexpected error: ' . $e->getMessage(),
                'status_code' => 0,
            ];
        }
    }

    /**
     * Retrieve tracking information for a carrier/tracking number.
     *
     * @return array{success: bool, data?: array, error?: string, status_code?: int}
     */
    public function getTracking(string $carrier, string $trackingNumber): array
    {
        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'Shippo API key is not configured or is invalid.',
                'status_code' => 0,
            ];
        }

        try {
            $response = Http::withHeaders($this->headers())
                ->timeout($this->timeout)
                ->get(self::BASE_URL . "/tracks/", [
                    'carrier' => $carrier,
                    'tracking_number' => $trackingNumber,
                ]);

            if ($response->successful()) {
                return ['success' => true, 'data' => $response->json(), 'status_code' => $response->status()];
            }

            return [
                'success' => false,
                'error' => $this->extractErrorMessage($response),
                'status_code' => $response->status(),
            ];
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('Shippo tracking connection error for ' . $carrier . ' ' . $trackingNumber, ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'error' => 'Unable to connect to Shippo tracking API. Please try again later.',
                'status_code' => 0,
            ];
        } catch (\Illuminate\Http\Client\RequestException $e) {
            Log::error('Shippo tracking request error', ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'error' => 'Shippo tracking request failed: ' . $e->getMessage(),
                'status_code' => $e->response?->status() ?? 0,
            ];
        } catch (\Throwable $e) {
            Log::error('Shippo tracking unexpected error', ['error' => $e->getMessage()]);
            return [
                'success' => false,
                'error' => 'Unexpected tracking error: ' . $e->getMessage(),
                'status_code' => 0,
            ];
        }
    }

    /**
     * Normalize a Shippo transaction status into one of the supported statuses.
     */
    public function normalizeTransactionStatus(?string $status): string
    {
        $status = strtoupper((string) $status);

        $map = [
            'SUCCESS' => self::TX_STATUS_SUCCESS,
            'WAITING' => self::TX_STATUS_WAITING,
            'QUEUED' => self::TX_STATUS_QUEUED,
            'ERROR' => self::TX_STATUS_ERROR,
            'REFUNDED' => self::TX_STATUS_REFUNDED,
            'REFUNDPENDING' => self::TX_STATUS_REFUND_PENDING,
            'REFUND_REJECTED' => self::TX_STATUS_REFUND_REJECTED,
            'REFUNDREJECTED' => self::TX_STATUS_REFUND_REJECTED,
        ];

        return $map[$status] ?? self::TRACK_STATUS_UNKNOWN;
    }

    /**
     * Normalize a Shippo tracking status into one of the supported statuses.
     */
    public function normalizeTrackingStatus(?string $status): string
    {
        $status = strtoupper((string) $status);

        $map = [
            'UNKNOWN' => self::TRACK_STATUS_UNKNOWN,
            'PRE_TRANSIT' => self::TRACK_STATUS_PRE_TRANSIT,
            'PRETRANSIT' => self::TRACK_STATUS_PRE_TRANSIT,
            'TRANSIT' => self::TRACK_STATUS_TRANSIT,
            'IN_TRANSIT' => self::TRACK_STATUS_TRANSIT,
            'DELIVERED' => self::TRACK_STATUS_DELIVERED,
            'RETURNED' => self::TRACK_STATUS_RETURNED,
            'FAILURE' => self::TRACK_STATUS_FAILURE,
            'FAILED' => self::TRACK_STATUS_FAILURE,
            'EXCEPTION' => self::TRACK_STATUS_FAILURE,
        ];

        return $map[$status] ?? self::TRACK_STATUS_UNKNOWN;
    }

    /**
     * Extract a human-readable error message from a failed HTTP response.
     */
    protected function extractErrorMessage(\Illuminate\Http\Client\Response $response): string
    {
        $body = $response->json();

        if (is_array($body)) {
            if (! empty($body['detail'])) {
                return is_string($body['detail']) ? $body['detail'] : json_encode($body['detail']);
            }
            if (! empty($body['error'])) {
                return is_string($body['error']) ? $body['error'] : json_encode($body['error']);
            }
            if (! empty($body['messages']) && is_array($body['messages'])) {
                return collect($body['messages'])->map(fn ($m) => is_array($m) ? ($m['message'] ?? json_encode($m)) : (string) $m)->implode('; ');
            }
        }

        return $response->status() . ' ' . $response->reasonPhrase();
    }

    /**
     * Get a display label + badge CSS class for a transaction status.
     *
     * @return array{label: string, class: string}
     */
    public static function transactionStatusBadge(string $status): array
    {
        $labels = [
            self::TX_STATUS_SUCCESS => ['label' => 'Success', 'class' => 'bg-emerald-100 text-emerald-800'],
            self::TX_STATUS_WAITING => ['label' => 'Waiting', 'class' => 'bg-amber-100 text-amber-800'],
            self::TX_STATUS_QUEUED => ['label' => 'Queued', 'class' => 'bg-amber-100 text-amber-800'],
            self::TX_STATUS_ERROR => ['label' => 'Error', 'class' => 'bg-red-100 text-red-800'],
            self::TX_STATUS_REFUNDED => ['label' => 'Refunded', 'class' => 'bg-sky-100 text-sky-800'],
            self::TX_STATUS_REFUND_PENDING => ['label' => 'Refund Pending', 'class' => 'bg-sky-100 text-sky-800'],
            self::TX_STATUS_REFUND_REJECTED => ['label' => 'Refund Rejected', 'class' => 'bg-red-100 text-red-800'],
            self::TRACK_STATUS_UNKNOWN => ['label' => 'Unknown', 'class' => 'bg-slate-100 text-slate-600'],
        ];

        return $labels[$status] ?? $labels[self::TRACK_STATUS_UNKNOWN];
    }

    /**
     * Get a display label + badge CSS class for a tracking status.
     *
     * @return array{label: string, class: string}
     */
    public static function trackingStatusBadge(string $status): array
    {
        $labels = [
            self::TRACK_STATUS_UNKNOWN => ['label' => 'Unknown', 'class' => 'bg-slate-100 text-slate-600'],
            self::TRACK_STATUS_PRE_TRANSIT => ['label' => 'Pre Transit', 'class' => 'bg-amber-100 text-amber-800'],
            self::TRACK_STATUS_TRANSIT => ['label' => 'In Transit', 'class' => 'bg-blue-100 text-blue-800'],
            self::TRACK_STATUS_DELIVERED => ['label' => 'Delivered', 'class' => 'bg-emerald-100 text-emerald-800'],
            self::TRACK_STATUS_RETURNED => ['label' => 'Returned', 'class' => 'bg-violet-100 text-violet-800'],
            self::TRACK_STATUS_FAILURE => ['label' => 'Failure', 'class' => 'bg-red-100 text-red-800'],
        ];

        return $labels[$status] ?? $labels[self::TRACK_STATUS_UNKNOWN];
    }
}
