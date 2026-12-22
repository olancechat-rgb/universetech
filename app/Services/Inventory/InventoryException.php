<?php

namespace App\Services\Inventory;

/**
 * Business-rule failure inside the inventory domain (insufficient stock, wrong document
 * status, empty lines, …). Controllers catch it and flash the message back to the user.
 */
class InventoryException extends \RuntimeException
{
}
