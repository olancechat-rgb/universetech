@php
    /** @var string $status  Order status key → DB-driven name + colour (order_statuses) */
    $__badge = app(\App\Services\OrderStatusService::class)->badge($status ?? null);
@endphp
<span class="pill st-pill" style="{{ $__badge['style'] }}"><span class="st-dot" style="background: {{ $__badge['color'] }};"></span>{{ $__badge['name'] }}</span>
