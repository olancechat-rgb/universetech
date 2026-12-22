<?php

namespace App\Services\SupplyChain;

use RuntimeException;

/** Business-rule failure in the Supply Chain module (shown to the admin as a flash error). */
class SupplyChainException extends RuntimeException
{
}
