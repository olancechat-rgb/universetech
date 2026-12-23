<?php

namespace App\Services\Courier;

/** User-facing courier error (booking blocked, API rejected the parcel, …). */
class CourierException extends \RuntimeException
{
}
