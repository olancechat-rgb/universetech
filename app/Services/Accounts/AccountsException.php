<?php

namespace App\Services\Accounts;

use RuntimeException;

/** Thrown when a voucher cannot be posted (unbalanced, invalid account, already voided, …). */
class AccountsException extends RuntimeException
{
}
