<?php

namespace App\Services\Payments;

/**
 * User-presentable payment error (gateway not configured, gateway rejected the request, …).
 */
class PaymentException extends \RuntimeException
{
}
