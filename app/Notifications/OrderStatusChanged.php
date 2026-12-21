<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Notification;

/**
 * Database notification sent to the customer when an order moves to a status whose
 * `notify_customer` flag is on (Phase 11A — Order Status Engine).
 */
class OrderStatusChanged extends Notification
{
    /** @param array{key: string, name: string, color: string} $status */
    public function __construct(
        private readonly Order $order,
        private readonly array $status,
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
        return [
            'type' => 'order_status',
            'title' => 'Order '.$this->order->order_no.' is now '.$this->status['name'],
            'message' => $this->note ?: 'Your order status was updated.',
            'order_no' => $this->order->order_no,
            'status' => $this->status['key'],
            'status_name' => $this->status['name'],
            'color' => $this->status['color'],
            'url' => route('account.orders.show', ['order' => $this->order->order_no]),
        ];
    }
}
