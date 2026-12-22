<?php

namespace App\Services\Pos;

/**
 * Business-rule failure inside the POS domain (no open shift, short payment, discount over
 * the limit, insufficient stock, over-return, …). Controllers catch it and flash the message.
 */
class PosException extends \RuntimeException
{
}
