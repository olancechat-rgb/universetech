@php
    /** @var string $status  Order status → pill class + label */
    $map = [
        'pending' => ['pending', 'Pending'],
        'confirmed' => ['info', 'Confirmed'],
        'processing' => ['info', 'Processing'],
        'shipped' => ['pending', 'Shipped'],
        'delivered' => ['success', 'Delivered'],
        'cancelled' => ['danger', 'Cancelled'],
        'returned' => ['danger', 'Returned'],
    ];
    [$class, $label] = $map[$status] ?? ['muted', ucfirst($status)];
@endphp
<span class="pill {{ $class }}">{{ $label }}</span>
