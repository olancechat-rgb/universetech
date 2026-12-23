<?php

namespace App\Notifications;

use App\Models\StockRequest;
use Illuminate\Notifications\Notification;

/**
 * Phase 20 — database notification for inter-branch stock request activity.
 * Shown in the admin notification centre (header bell → /admin/notifications).
 */
class StockRequestEvent extends Notification
{
    public const CREATED = 'created';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const DISPATCHED = 'dispatched';
    public const RECEIVED = 'received';
    public const CANCELLED = 'cancelled';

    public function __construct(
        private readonly StockRequest $stockRequest,
        private readonly string $event,
        private readonly ?string $note = null,
    ) {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $req = $this->stockRequest;
        $from = $req->fromWarehouse?->name ?? 'the source branch';
        $to = $req->toWarehouse?->name ?? 'the requesting branch';
        $lines = $req->items->count();
        $requested = $req->unitsRequested();
        $approved = $req->unitsApproved();
        $dispatched = $req->unitsDispatched();
        $received = $req->unitsReceived();

        [$title, $message] = match ($this->event) {
            self::CREATED => [
                'Stock request '.$req->request_no.' needs review',
                $to.' requested '.$lines.' '.($lines === 1 ? 'product' : 'products').' ('.$requested.' '.($requested === 1 ? 'unit' : 'units').') from '.$from.'. Review it, adjust quantities if needed, then approve or reject.',
            ],
            self::APPROVED => [
                'Stock request '.$req->request_no.' approved',
                $from.' approved '.$approved.' of '.$requested.' requested units — ready to dispatch.'
                    .($this->note ? ' Note: '.$this->note : ''),
            ],
            self::REJECTED => [
                'Stock request '.$req->request_no.' rejected',
                $from.' rejected the request.'.($this->note ? ' Reason: '.$this->note : ''),
            ],
            self::DISPATCHED => [
                'Stock request '.$req->request_no.' is on the way',
                $from.' dispatched '.$dispatched.' '.($dispatched === 1 ? 'unit' : 'units').' — confirm receipt at '.$to.' when the stock arrives.',
            ],
            self::RECEIVED => [
                'Stock request '.$req->request_no.' received',
                $to.' confirmed receipt of '.$received.' '.($received === 1 ? 'unit' : 'units').' from '.$from.'.',
            ],
            self::CANCELLED => [
                'Stock request '.$req->request_no.' cancelled',
                $to.' cancelled the request to '.$from.'.'.($this->note ? ' Note: '.$this->note : ''),
            ],
            default => ['Stock request '.$req->request_no.' updated', 'The stock request was updated.'],
        };

        return [
            'type' => 'stock_request',
            'event' => $this->event,
            'title' => $title,
            'message' => $message,
            'request_id' => $req->id,
            'request_no' => $req->request_no,
            'status' => $req->status,
            'url' => route('admin.branches.requests.show', $req),
        ];
    }
}
