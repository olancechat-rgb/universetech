<?php

namespace App\Services\Hr;

use RuntimeException;

/** Business-rule failure inside the HR module (caught by controllers → flash error). */
class HrException extends RuntimeException
{
}
