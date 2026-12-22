<?php

namespace App\Http\Controllers;

use App\Jobs\SyncSquareTimecardWebhookJob;
use App\Models\SalesInvoice;
use App\Models\SquareWebhookEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SquareWebhookController extends Controller
{
    /**
     * Handle incoming webhooks from Square.
     */
    public function handle(Request $request)
    {
        $signatureKey = config('services.square.webhook_signature_key');
        if (!empty($signatureKey)) {
            $providedSig = (string) $request->header('x-square-hmacsha256-signature', '');
            $notificationUrl = config('services.square.webhook_notification_url') ?: $request->fullUrl();
            $expectedSig = base64_encode(hash_hmac('sha256', $notificationUrl . $request->getContent(), $signatureKey, true));

            if ($providedSig === '' || !hash_equals($expectedSig, $providedSig)) {
                Log::warning('Square Webhook rejected: invalid signature', [
                    'ip' => $request->ip(),
                ]);
                return response()->json(['status' => 'unauthorized'], 401);
            }
        } elseif (app()->isProduction() || config('hr.square.allow_production') === true) {
            Log::error('Square Webhook rejected: SQUARE_WEBHOOK_SIGNATURE_KEY is not configured in production.');

            return response()->json(['status' => 'unavailable'], 503);
        }

        $payload = $request->all();
        $eventType = $payload['type'] ?? null;
        $eventId = $payload['event_id'] ?? null;

        if (is_string($eventType) && in_array($eventType, [
            'labor.timecard.created',
            'labor.timecard.updated',
            'labor.timecard.deleted',
        ], true)) {
            return $this->handleLaborTimecardEvent($eventId, $eventType, $payload);
        }

        $eventData = $payload['data']['object']['invoice'] ?? null;

        Log::info('Square Webhook received', [
            'type' => $eventType,
            'invoice_id' => $eventData['id'] ?? null,
        ]);

        if (!$eventData || empty($eventData['id'])) {
            return response()->json(['status' => 'ignored', 'reason' => 'No invoice data found'], 200);
        }

        $squareInvoiceId = $eventData['id'];
        $invoiceStatus = strtoupper((string) ($eventData['status'] ?? ''));
        $publicUrl = $eventData['public_url'] ?? null;

        $invoice = SalesInvoice::where('square_invoice_id', $squareInvoiceId)->first();
        if (!$invoice) {
            Log::warning('Square Webhook: No matching Laravel invoice found for Square ID', ['square_invoice_id' => $squareInvoiceId]);
            return response()->json(['status' => 'not_found'], 200);
        }

        $updateData = [
            'square_status' => $invoiceStatus ?: $invoice->square_status,
        ];

        if (!empty($publicUrl)) {
            $updateData['square_public_url'] = $publicUrl;
        }

        if ($eventType === 'invoice.payment_made' || $invoiceStatus === 'PAID') {
            $updateData['status'] = SalesInvoice::STATUS_PAID;
            $updateData['square_status'] = 'PAID';
            if (!$invoice->paid_at) {
                $updateData['paid_at'] = now();
            }
            Log::info("Sales Invoice {$invoice->invoice_number} marked as PAID via Square Webhook");
        } elseif ($eventType === 'invoice.canceled' || $invoiceStatus === 'CANCELED') {
            $updateData['status'] = SalesInvoice::STATUS_UNPAID;
            $updateData['square_status'] = 'CANCELED';
            Log::info("Sales Invoice {$invoice->invoice_number} marked as CANCELED via Square Webhook");
        } elseif ($invoiceStatus === 'UNPAID' || $invoiceStatus === 'SCHEDULED') {
            $updateData['status'] = SalesInvoice::STATUS_UNPAID;
        }

        $invoice->update($updateData);
        $freshInvoice = $invoice->fresh(['items.inventory', 'repairEntry']);
        $freshInvoice?->syncLinkedRepairEntry();
        $freshInvoice?->syncInventoryStockAndEbay();

        return response()->json(['status' => 'success', 'invoice_number' => $invoice->invoice_number], 200);
    }

    private function handleLaborTimecardEvent(?string $eventId, string $eventType, array $payload)
    {
        if ($eventId && SquareWebhookEvent::where('event_id', $eventId)->exists()) {
            return response()->json(['status' => 'duplicate'], 200);
        }

        $recordedId = $eventId ?: uniqid('evt_', true);

        try {
            SquareWebhookEvent::create([
                'event_id' => $recordedId,
                'event_type' => $eventType,
                'received_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['status' => 'duplicate'], 200);
        }

        SyncSquareTimecardWebhookJob::dispatch($recordedId, $eventType, $payload);

        return response()->json(['status' => 'queued'], 200);
    }
}
