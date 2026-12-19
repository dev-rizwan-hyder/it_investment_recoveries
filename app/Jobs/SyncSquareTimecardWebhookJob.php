<?php

namespace App\Jobs;

use App\Models\SquareWebhookEvent;
use App\Services\Hr\SquareTimecardSync;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncSquareTimecardWebhookJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $eventId,
        public string $eventType,
        public array $payload,
    ) {}

    public function handle(SquareTimecardSync $sync): void
    {
        $timecardId = data_get($this->payload, 'data.object.timecard.id')
            ?? data_get($this->payload, 'data.id');

        if (! $timecardId) {
            Log::warning('Square labor webhook missing timecard ID', [
                'event_id' => $this->eventId,
                'event_type' => $this->eventType,
            ]);
            $this->markProcessed();

            return;
        }

        if ($this->eventType === 'labor.timecard.deleted') {
            $sync->deleteTimecardBySquareId((string) $timecardId);
            $this->markProcessed();

            return;
        }

        $timecard = $sync->retrieveTimecard((string) $timecardId);
        if ($timecard) {
            $sync->syncSingleTimecard($timecard);
        }

        $this->markProcessed();
    }

    private function markProcessed(): void
    {
        SquareWebhookEvent::where('event_id', $this->eventId)
            ->update(['processed_at' => now()]);
    }
}
