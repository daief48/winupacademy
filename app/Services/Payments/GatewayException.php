<?php

namespace App\Services\Payments;

use RuntimeException;

/** A gateway call failed. The message must never contain credentials; it is safe to log. */
class GatewayException extends RuntimeException {}
