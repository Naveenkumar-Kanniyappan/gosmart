<?php

namespace App\Exceptions;

use RuntimeException;

/** Shown to the customer as-is; anything else is logged and generic. */
class CheckoutException extends RuntimeException {}
